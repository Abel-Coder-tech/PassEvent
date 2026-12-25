<?php

namespace App\Models;

use App\Observers\EvenementObserver;
use App\Services\AffiliationService;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[ObservedBy(EvenementObserver::class)]
class Evenement extends Model
{
    use HasFactory;

    protected $table = 'evenement';

    private ?bool $multiJourCache = null;

    /** @var array<int, int> */
    private array $occupationCache = [];

    private ?int $occupationEvenementCache = null;

    // Intervalle (en heures) après l'heure de début pendant lequel le scan reste
    // valide : aligné sur la vente (un billet acheté le jour même doit passer).
    public const DUREE_SCAN_HEURES = 20;

    // La billetterie reste ouverte le jour même : elle ne se ferme que 20 h
    // après l'heure de début de la (dernière) session.
    public const DUREE_VENTE_APRES_DEBUT_HEURES = 20;

    // Seuil « encore en vente » pour les requêtes : une session qui a commencé
    // il y a moins de 20 h est toujours achetable.
    public static function seuilDebutEnVente(): \Illuminate\Support\Carbon
    {
        return now()->subHours(self::DUREE_VENTE_APRES_DEBUT_HEURES);
    }

    protected $fillable = [
        'user_id',
        'titre',
        'slug',
        'description',
        'date_event',
        'lieu',
        'categorie',
        'capacite',
        'quota_vendu',
        'image',
        'statut',
        'interne',
        'auteur_nom',
        'auteur_prenom',
        'type_evenement',
        'gratuit',
        'ventes_fermees',
        'billetterie_ouverte',
        'billetterie_ouvre_le',
        'ventes_especes',
        'commission_pourcentage',
        'commission_nouvelle_regle',
        'commission_part_acheteur',
        'co_parrainage_actif',
        'co_parrainage_pourcentage',
        'cashback_pourcentage',
        'max_agents_vente',
        'max_agents_scan',
        'a_la_une',
        'a_la_une_ordre',
    ];

    protected function casts(): array
    {
        return [
            'date_event' => 'datetime',
            'gratuit' => 'boolean',
            'interne' => 'boolean',
            'ventes_fermees' => 'boolean',
            'billetterie_ouverte' => 'boolean',
            'billetterie_ouvre_le' => 'datetime',
            'commission_pourcentage' => 'float',
            'commission_nouvelle_regle' => 'boolean',
            'commission_part_acheteur' => 'decimal:2',
            'co_parrainage_actif' => 'boolean',
            'co_parrainage_pourcentage' => 'float',
            'cashback_pourcentage' => 'float',
            'liens_affiliation_maintenus' => 'boolean',
            'max_agents_vente' => 'integer',
            'max_agents_scan' => 'integer',
            'a_la_une' => 'boolean',
            'a_la_une_ordre' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $evenement) {
            if (empty($evenement->slug)) {
                $evenement->slug = self::genererSlugUnique($evenement->titre ?? '', $evenement->id);
            }
        });

        static::updating(function (self $evenement) {
            if ($evenement->isDirty('titre') || empty($evenement->slug)) {
                $evenement->slug = self::genererSlugUnique($evenement->titre ?? '', $evenement->id);
            }
        });
    }

    // URL par slug (le nom de l'événement), les anciens liens par id restent acceptés
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $evenement = $this->newQuery()->where('slug', $value)->first();
        if ($evenement) {
            return $evenement;
        }

        if (ctype_digit((string) $value)) {
            return $this->newQuery()->whereKey($value)->first();
        }

        return null;
    }

    public static function genererSlugUnique(string $titre, ?int $ignoreId = null): string
    {
        $base = Str::slug($titre) ?: 'evenement';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }

    // Scope : événements mis à la une, triés par ordre
    // Événements visibles du public : exclut les événements internes du super admin
    public function scopeVisiblesPublic(Builder $query): Builder
    {
        // Organisateur à la corbeille : ses événements disparaissent du public
        return $query->where('interne', false)
            ->whereHas('user', fn (Builder $u) => $u->whereNull('users.deleted_at'));
    }

    // Organisateur placé dans la corbeille
    public function organisateurALaCorbeille(): bool
    {
        return (bool) $this->user?->trashed();
    }

    // Auteur affiché d'un événement interne (« Prénom Nom »)
    public function auteurComplet(): ?string
    {
        $nom = trim(($this->auteur_prenom ?? '').' '.($this->auteur_nom ?? ''));

        return $nom !== '' ? $nom : null;
    }

    public function scopeALaUne($query)
    {
        return $query->where('a_la_une', true)
            ->orderBy('a_la_une_ordre')
            ->orderBy('date_event');
    }

    // Événements sur lesquels on peut encore agir (créer un agent, un code
    // promo, vendre, générer des billets…) : à venir ou en cours (jusqu'à 20 h
    // après le début de la dernière session), ni annulés. Un événement terminé
    // reste consultable mais n'est plus proposé dans ces listes.
    public function scopeOuvertsAuxActions(Builder $query): Builder
    {
        return $query->withUpcomingDate()->where('statut', '!=', 'annulé');
    }

    // Événements passés montrés au public (« Ils ont déjà eu lieu ») :
    // publiés ou terminés, dont toutes les sessions sont finies (20 h après le début).
    public function scopePassesPublics(Builder $query): Builder
    {
        $seuil = static::seuilDebutEnVente();

        return $query->visiblesPublic()
            ->whereIn('statut', ['publié', 'terminé'])
            ->where(function (Builder $q) use ($seuil) {
                $q->where(fn (Builder $avecDates) => $avecDates->whereHas('dates')
                    ->whereDoesntHave('dates', fn (Builder $d) => $d->where('date_debut', '>=', $seuil)))
                    ->orWhere(fn (Builder $sansDates) => $sansDates->whereDoesntHave('dates')
                        ->where('date_event', '<', $seuil));
            })
            ->orderBy('date_event', 'desc');
    }

    public function scopeWithUpcomingDate(Builder $query): Builder
    {
        // Une session commencée il y a moins de 20 h est encore en vente.
        $now = static::seuilDebutEnVente();

        return $query->where(function (Builder $upcoming) use ($now) {
            $upcoming->whereHas('dates', fn (Builder $dates) => $dates->where('date_debut', '>=', $now))
                ->orWhere(function (Builder $withoutDates) use ($now) {
                    $withoutDates->whereDoesntHave('dates')
                        ->where('date_event', '>=', $now);
                });
        });
    }

    // Plage [début, fin] d'un filtre rapide public, toujours à partir de maintenant.
    // weekend : en semaine, le samedi-dimanche qui arrive ; le week-end, le reste du week-end en cours.
    public static function periodeFiltre(?string $filtre): ?array
    {
        $now = now();

        return match ($filtre) {
            // « Aujourd'hui » inclut les événements déjà commencés ce jour (encore en vente)
            'aujourdhui' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'weekend' => [
                $now->isWeekend() ? $now : $now->copy()->next(\Carbon\Carbon::SATURDAY)->startOfDay(),
                ($now->isSunday() ? $now->copy() : $now->copy()->next(\Carbon\Carbon::SUNDAY))->endOfDay(),
            ],
            'mois' => [$now, $now->copy()->endOfMonth()],
            default => null,
        };
    }

    // Événements ayant une date (ou date_event s'il n'y a pas de dates détaillées) dans la période du filtre.
    public function scopeDansPeriode(Builder $query, ?string $filtre): Builder
    {
        if (! $periode = static::periodeFiltre($filtre)) {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($periode) {
            $sub->whereHas('dates', fn (Builder $d) => $d->whereBetween('date_debut', $periode))
                ->orWhere(fn (Builder $sansDates) => $sansDates->whereDoesntHave('dates')
                    ->whereBetween('date_event', $periode));
        });
    }

    public function getTextes(): array
    {
        // Traduits sur les pages publiques (lang/en.json) ; inchangés en français
        return array_map(fn ($texte) => __($texte), $this->textesBruts());
    }

    private function textesBruts(): array
    {
        return match ($this->type_evenement) {
            'formation' => [
                'type' => 'formation',
                'acheter' => "S'inscrire",
                'acheter_billet' => "S'inscrire à la formation",
                'cloturee' => 'Inscriptions clôturées',
                'billet' => 'Billet',
                'billet_pluriel' => 'Billets',
                'participer_gratuit' => "S'inscrire gratuitement",
                'places' => 'places disponibles',
                'presenter' => 'Présentez votre billet à l\'entrée de l\'événement',
            ],
            'conference' => [
                'type' => 'conference',
                'acheter' => "S'inscrire",
                'acheter_billet' => "S'inscrire à la conférence",
                'cloturee' => 'Inscriptions clôturées',
                'billet' => 'Place',
                'billet_pluriel' => 'Places',
                'participer_gratuit' => "S'inscrire gratuitement",
                'places' => 'places disponibles',
                'presenter' => 'Présentez votre confirmation à l\'entrée',
            ],
            default => [
                'type' => 'spectacle',
                'acheter' => 'Acheter un billet',
                'acheter_billet' => 'Acheter un billet',
                'cloturee' => 'Vente clôturée',
                'billet' => 'Billet',
                'billet_pluriel' => 'Billets',
                'participer_gratuit' => 'Participer gratuitement',
                'places' => 'places disponibles',
                'presenter' => 'Présentez votre billet à l\'entrée de l\'événement',
            ],
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function tarifs(): HasMany
    {
        return $this->hasMany(Tarif::class);
    }

    public function demandesModificationTarif(): HasMany
    {
        return $this->hasMany(DemandeModificationTarif::class, 'evenement_id');
    }

    public function codesPromos(): HasMany
    {
        return $this->hasMany(CodePromo::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function ventesPayeesHorsBilletsPhysiques(): HasMany
    {
        return $this->tickets()
            ->where('statut_paiement', 'payé')
            ->whereNull('lot_physique_id')
            ->where(function (Builder $query) {
                $query->whereNull('annule')->orWhere('annule', false);
            })
            ->where(function (Builder $query) {
                $query->whereNull('source')->orWhere('source', '!=', 'physique');
            });
    }

    public function suppressionOrganisateurBloquee(): bool
    {
        if ($this->gratuit) {
            return false;
        }

        $aVentesEligibles = array_key_exists('has_successful_non_physical_sales', $this->attributes)
            ? (bool) $this->attributes['has_successful_non_physical_sales']
            : $this->ventesPayeesHorsBilletsPhysiques()->exists();

        if (! $aVentesEligibles) {
            return false;
        }

        $derniereDate = $this->relationLoaded('dates')
            ? $this->dates->max('date_debut')
            : $this->dates()->max('date_debut');
        $dateEvenement = $derniereDate ?? $this->date_event;

        return $dateEvenement !== null && \Illuminate\Support\Carbon::parse($dateEvenement)->isFuture();
    }

    public function affiliateEventLinks(): HasMany
    {
        return $this->hasMany(AffiliateEventLink::class, 'evenement_id');
    }

    public function lotsPhysiques(): HasMany
    {
        return $this->hasMany(LotPhysique::class);
    }

    public function scanAccessCodes(): HasMany
    {
        return $this->hasMany(ScanAccessCode::class);
    }

    // Sessions/jours de l'événement (multi-jours), triées par ordre
    public function dates(): HasMany
    {
        return $this->hasMany(EvenementDate::class, 'evenement_id')->orderBy('ordre')->orderBy('date_debut');
    }

    /**
     * Textes de la vignette date affichée sur l'image de la page publique, sans les heures.
     *  - un jour : « 31 / déc. »
     *  - jours qui se suivent : « 8–9 / janv. / 2 jours »
     *  - à cheval sur deux mois : « 30–1 / janv. – févr. / 3 jours »
     *  - dates espacées : première date puis « +2 dates », un intervalle serait trompeur
     *
     * @return array{jour: string, mois: string, detail: string|null}|null
     */
    public function vignetteDate(): ?array
    {
        $debuts = $this->dates->pluck('date_debut')->filter()->sort()->values();
        if ($debuts->isEmpty()) {
            $debuts = collect([$this->date_event])->filter()->values();
        }
        if ($debuts->isEmpty()) {
            return null;
        }

        $premier = $debuts->first();
        $jours = $debuts->unique(fn ($date) => $date->toDateString())->values();
        $dernier = $jours->last();
        $mois = fn ($date) => $date->isoFormat('MMM');

        if ($jours->count() === 1) {
            return ['jour' => $premier->format('j'), 'mois' => $mois($premier), 'detail' => null];
        }

        $seSuivent = $premier->copy()->startOfDay()->addDays($jours->count() - 1)->isSameDay($dernier);
        if (! $seSuivent) {
            $autres = $jours->count() - 1;

            return [
                'jour' => $premier->format('j'),
                'mois' => $mois($premier),
                'detail' => $autres === 1 ? __('+1 date') : __('+:n dates', ['n' => $autres]),
            ];
        }

        return [
            'jour' => $premier->format('j').'–'.$dernier->format('j'),
            'mois' => $premier->isSameMonth($dernier) ? $mois($premier) : $mois($premier).' – '.$mois($dernier),
            'detail' => __(':n jours', ['n' => $jours->count()]),
        ];
    }

    /**
     * Dates de l'événement en une phrase courte, sans les heures :
     * « 31 déc. 2026 », « Du 8 au 9 janvier » ou « 3 dates, du 8 au 22 janvier ».
     */
    public function periodeTexte(): ?string
    {
        $jours = $this->dates->pluck('date_debut')->filter()->sort()
            ->unique(fn ($date) => $date->toDateString())->values();
        $premier = $jours->first() ?? $this->date_event;
        if (! $premier) {
            return null;
        }
        if ($jours->count() <= 1) {
            return $premier->isoFormat('D MMM YYYY');
        }

        $dernier = $jours->last();
        $bornes = [
            'debut' => $premier->isoFormat($premier->isSameMonth($dernier) ? 'Do' : 'Do MMMM'),
            'fin' => $dernier->isoFormat('Do MMMM'),
        ];
        $seSuivent = $premier->copy()->startOfDay()->addDays($jours->count() - 1)->isSameDay($dernier);

        return $seSuivent
            ? __('Du :debut au :fin', $bornes)
            : __(':n dates, du :debut au :fin', ['n' => $jours->count()] + $bornes);
    }

    /**
     * Heure de début affichée sous le titre : « 20:00 », ou « À partir de 18:00 »
     * (la plus tôt) quand les jours ne commencent pas tous à la même heure.
     */
    public function heureTexte(): ?string
    {
        $debuts = $this->dates->pluck('date_debut')->filter();
        if ($debuts->isEmpty()) {
            $debuts = collect([$this->date_event])->filter();
        }
        $heures = $debuts->map(fn ($date) => $date->format('H:i'))->unique()->sort()->values();

        return match (true) {
            $heures->isEmpty() => null,
            $heures->count() === 1 => $heures->first(),
            default => __('À partir de :heure', ['heure' => $heures->first()]),
        };
    }

    // Un événement est considéré multijours dès qu'il possède plus d'une
    // session. La capacité est alors raisonnée par jour.
    public function estMultiJour(): bool
    {
        if ($this->multiJourCache === null) {
            // Réutilise un withCount('dates') ou une relation déjà chargée pour
            // éviter une requête par événement dans les listes.
            $this->multiJourCache = match (true) {
                array_key_exists('dates_count', $this->attributes) => (int) $this->attributes['dates_count'] > 1,
                $this->relationLoaded('dates') => $this->dates->count() > 1,
                default => $this->dates()->count() > 1,
            };
        }

        return $this->multiJourCache;
    }

    public function capacitePourJour(EvenementDate $jour): int
    {
        return $jour->capaciteEffective();
    }

    // Jours couverts par un tarif pour le calcul des places : son jour s'il en
    // a un, sinon les jours pas encore terminés de l'événement (pack). Un jour
    // passé, même complet, ne doit pas bloquer la vente d'un pack.
    public function joursCouvertsParTarif(?Tarif $tarif): Collection
    {
        if ($tarif && $tarif->evenement_date_id) {
            $jour = $tarif->relationLoaded('jour') ? $tarif->jour : $tarif->jour()->first();

            return $jour ? collect([$jour]) : collect();
        }

        return $this->dates()->get()
            ->reject(fn (EvenementDate $jour) => $jour->estTermine())
            ->values();
    }

    // Premier jour payant : un jour est gratuit s'il propose au moins un tarif
    // à la journée et que tous ses tarifs actifs sont à 0 F. Un jour sans tarif
    // propre n'est accessible que par un pack, il est donc considéré payant.
    public function premierJourPayant(): ?EvenementDate
    {
        if ($this->gratuit) {
            return null;
        }

        $tarifsParJour = $this->tarifs()
            ->whereNotNull('evenement_date_id')
            ->where('statut', 'actif')
            ->get(['evenement_date_id', 'prix'])
            ->groupBy('evenement_date_id');

        return $this->dates()->get()->first(function (EvenementDate $jour) use ($tarifsParJour) {
            $tarifs = $tarifsParJour->get($jour->id);

            return $tarifs === null || $tarifs->contains(fn ($tarif) => (float) $tarif->prix > 0);
        });
    }

    // Fin de la vente des packs simples (un pack VIP se vend jusqu'au dernier jour, voir
    // Tarif::estEncoreVendable) : 20 h après le début du premier jour payant (repli sur le
    // dernier jour si tous les jours sont gratuits). `null` = pas de limite
    // propre aux packs (événement mono-jour ou gratuit).
    public function finVentePacks(): ?\Carbon\CarbonInterface
    {
        if ($this->gratuit || ! $this->estMultiJour()) {
            return null;
        }

        // Sans aucun billet à la journée (événements créés avant les tarifs par
        // jour), le pack est le seul moyen d'entrer : il reste en vente jusqu'au
        // bout, comme avant.
        if (! $this->tarifs()->whereNotNull('evenement_date_id')->where('statut', 'actif')->exists()) {
            return null;
        }

        $jour = $this->premierJourPayant() ?? $this->derniereDate();

        return $jour?->finVente();
    }

    // Un pack VIP se reconnaît à son nom (« Pack VIP », « Pass VIP »…).
    public static function estPackVip(Tarif $tarif): bool
    {
        return $tarif->evenement_date_id === null && Str::contains(Str::lower($tarif->nom), 'vip');
    }

    // Économie d'un pack simple : somme des tarifs à la journée − prix du pack.
    // `null` si le pack est VIP, si un jour n'a pas de tarif à la journée, ou si
    // le pack ne fait rien économiser.
    public function economiePack(Tarif $pack): ?int
    {
        if ($pack->evenement_date_id !== null || self::estPackVip($pack) || ! $this->estMultiJour()) {
            return null;
        }

        $prixParJour = $this->tarifs()
            ->whereNotNull('evenement_date_id')
            ->where('statut', 'actif')
            ->get(['evenement_date_id', 'prix'])
            ->groupBy('evenement_date_id')
            ->map(fn ($tarifs) => (float) $tarifs->min('prix'));

        $jours = $this->dates()->pluck('id');
        if ($jours->isEmpty() || $jours->contains(fn ($id) => ! $prixParJour->has($id))) {
            return null;
        }

        $economie = (int) round($jours->sum(fn ($id) => $prixParJour[$id]) - (float) $pack->prix);

        return $economie > 0 ? $economie : null;
    }

    // Prix « à partir de » des listes publiques : le plus petit prix payant.
    // Un jour ou un tarif gratuit est ignoré tant qu'il existe un tarif payant
    // (Jour 1 gratuit, Jour 2 à 1000 F, Jour 3 à 500 F -> 500 F). 0 si tous
    // les tarifs sont gratuits, null s'il n'y a aucun tarif.
    public function prixAPartirDe(): ?float
    {
        $prix = $this->tarifs->pluck('prix')->map(fn ($p) => (float) $p);

        if ($prix->isEmpty()) {
            return null;
        }

        $payants = $prix->filter(fn ($p) => $p > 0);

        return $payants->isEmpty() ? 0.0 : $payants->min();
    }

    // Places déjà prises pour un jour : billets rattachés à ce jour + billets
    // valables toutes les dates (packs et billets historiques).
    public function occupationJour(EvenementDate $jour): int
    {
        if (array_key_exists($jour->id, $this->occupationCache)) {
            return $this->occupationCache[$jour->id];
        }

        return $this->occupationCache[$jour->id] = (int) Ticket::query()
            ->where('evenement_id', $this->id)
            ->where(fn (Builder $q) => $q->where('evenement_date_id', $jour->id)->orWhereNull('evenement_date_id'))
            ->actifsPourCapacite()
            ->sum('quantite');
    }

    // Places occupées sur tout l'événement (mono-jour) : les billets physiques
    // des lots de la plateforme comptent comme les ventes en ligne.
    public function occupationEvenement(): int
    {
        if ($this->occupationEvenementCache !== null) {
            return $this->occupationEvenementCache;
        }

        return $this->occupationEvenementCache = (int) Ticket::query()
            ->where('evenement_id', $this->id)
            ->actifsPourCapacite()
            ->sum('quantite');
    }

    // Places promises par les tarifs sur un jour : stocks des billets du jour
    // + stocks des packs (qui occupent chaque jour). Les stocks illimités
    // (null) ne comptent pas.
    public function stocksTarifsPourJour(EvenementDate $jour): int
    {
        return (int) $this->tarifs()
            ->where(fn (Builder $q) => $q->whereNull('evenement_date_id')->orWhere('evenement_date_id', $jour->id))
            ->sum('quantite_disponible');
    }

    // Places restantes pour un tarif : minimum sur les jours qu'il couvre.
    // Un événement mono-jour raisonne sur l'événement entier.
    public function placesRestantesPourTarif(?Tarif $tarif): int
    {
        if (! $this->estMultiJour()) {
            return max(0, (int) $this->capacite - $this->occupationEvenement());
        }

        $jours = $this->joursCouvertsParTarif($tarif);

        if ($jours->isEmpty()) {
            return max(0, (int) $this->capacite - $this->occupationEvenement());
        }

        return (int) $jours
            ->map(fn (EvenementDate $jour) => max(0, $this->capacitePourJour($jour) - $this->occupationJour($jour)))
            ->min();
    }

    // Reste-t-il de la place pour `$quantite` billets de ce tarif ? À appeler
    // sur un événement fraîchement chargé (idéalement verrouillé). `$dejaCompte`
    // retire de l'occupation les places que le billet concerné occupe déjà
    // (multijours : un billet en attente sans expiration est déjà compté).
    public function aPlacePour(?Tarif $tarif, int $quantite, int $dejaCompte = 0): bool
    {
        $this->resetCachesCapacite();

        if (! $this->estMultiJour()) {
            return $this->occupationEvenement() + $quantite <= (int) $this->capacite;
        }

        return $this->placesRestantesPourTarif($tarif) + $dejaCompte >= $quantite;
    }

    // Total des places encore disponibles sur les jours pas encore terminés.
    // Utilisé pour l'affichage (organisateur, public, agent) : une vente sur un
    // jour non limitant doit tout de même faire baisser ce compteur global,
    // alors que placesRestantesPourTarif() conserve la limite par jour qui
    // plafonne une commande (notamment pour un pack).
    public function placesRestantesTotales(): int
    {
        if (! $this->estMultiJour()) {
            return max(0, (int) $this->capacite - $this->occupationEvenement());
        }

        return (int) $this->placesParJour()
            ->reject(fn (array $ligne) => $ligne['termine'])
            ->sum('restantes');
    }

    // Places à afficher au public. Multi-jours : celles du jour le plus grand
    // (additionner les jours ferait croire à 20 000 places pour 4 × 5 000).
    public function placesAffichees(): int
    {
        if (! $this->estMultiJour()) {
            return $this->placesRestantesTotales();
        }

        return (int) $this->placesParJour()
            ->reject(fn (array $ligne) => $ligne['termine'])
            ->max('restantes');
    }

    // « 1 200 places disponibles », ou « 5 000 places disponibles par jour ».
    public function libellePlaces(): string
    {
        $texte = number_format($this->placesAffichees(), 0, ',', ' ').' '.$this->getTextes()['places'];

        return $this->estMultiJour() ? $texte.' '.__('par jour') : $texte;
    }

    // Bilan d'un événement passé, arrondi vers le bas : « Plus de 800 tickets
    // vendus ». Rien sous 50 billets, pour ne pas desservir l'organisateur.
    public function bilanVentes(): ?string
    {
        $n = (int) Ticket::query()
            ->where('evenement_id', $this->id)
            ->where('statut_paiement', 'payé')
            ->where(fn (Builder $q) => $q->whereNull('annule')->orWhere('annule', false))
            ->sum('quantite');

        if ($n < 50) {
            return null;
        }

        $pas = match (true) {
            $n < 100 => 10,
            $n < 1000 => 50,
            $n < 10000 => 500,
            default => 1000,
        };
        // « Plus de » doit rester vrai : 800 tout rond devient « plus de 750 »
        $arrondi = intdiv($n - 1, $pas) * $pas;
        $chiffre = number_format($arrondi, 0, ',', ' ');

        return $this->gratuit
            ? __('Plus de :n participants', ['n' => $chiffre])
            : __('Plus de :n tickets vendus', ['n' => $chiffre]);
    }

    // Détail de la jauge de chaque jour, pour l'affichage « total + par jour ».
    // @return Collection<int, array{jour: EvenementDate, capacite: int, occupees: int, restantes: int, termine: bool}>
    public function placesParJour(): Collection
    {
        return $this->dates()->get()->map(function (EvenementDate $jour) {
            $capacite = $this->capacitePourJour($jour);
            $occupees = $this->occupationJour($jour);

            return [
                'jour' => $jour,
                'capacite' => $capacite,
                'occupees' => $occupees,
                'restantes' => max(0, $capacite - $occupees),
                'termine' => $jour->estTermine(),
            ];
        });
    }

    // Plus aucune place vendable. Mono-jour : capacité globale. Multijours
    // gratuit : le billet unique couvre tous les jours restants. Multijours
    // payant : aucun tarif encore en vente n'a de place.
    public function estComplet(): bool
    {
        if (! $this->estMultiJour()) {
            return (int) $this->capacite <= 0 || $this->occupationEvenement() >= (int) $this->capacite;
        }

        if ($this->gratuit) {
            return $this->placesRestantesPourTarif(null) <= 0;
        }

        $tarifs = $this->tarifs()
            ->where('statut', 'actif')
            ->with('jour')
            ->get()
            ->filter(fn (Tarif $tarif) => $tarif->estEncoreVendable());

        if ($tarifs->isEmpty()) {
            return $this->placesRestantesTotales() <= 0;
        }

        return $tarifs->every(fn (Tarif $tarif) => $this->placesRestantesPourTarif($tarif) <= 0);
    }

    // Taux de remplissage en %. Multijours : places occupées sur l'ensemble
    // des jours rapportées à la somme des jauges. Mono-jour : places occupées
    // par les billets actifs, physiques compris.
    public function tauxRemplissage(): float
    {
        if (! $this->estMultiJour()) {
            return (int) $this->capacite > 0
                ? ($this->occupationEvenement() / (int) $this->capacite) * 100
                : 0.0;
        }

        $jours = $this->placesParJour();
        $capaciteTotale = (int) $jours->sum('capacite');

        return $capaciteTotale > 0
            ? min(100, ((int) $jours->sum('occupees') / $capaciteTotale) * 100)
            : 0.0;
    }

    // Jours qui portent déjà des tarifs ou des billets : leur date ne peut
    // plus être déplacée ni supprimée sans casser les ventes en cours.
    public function joursAvecTarifsOuBillets(): Collection
    {
        $ids = $this->tarifs()
            ->whereNotNull('evenement_date_id')
            ->pluck('evenement_date_id')
            ->merge(
                Ticket::query()
                    ->where('evenement_id', $this->id)
                    ->whereNotNull('evenement_date_id')
                    ->pluck('evenement_date_id')
            )
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return EvenementDate::whereIn('id', $ids)
            ->pluck('date_debut')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->unique()
            ->values();
    }

    public function resetCachesCapacite(): void
    {
        $this->multiJourCache = null;
        $this->occupationCache = [];
        $this->occupationEvenementCache = null;
    }

    // Dernière session de l'événement (pour expiration des ventes et scans)
    public function derniereDate(): ?EvenementDate
    {
        return $this->dates()->reorder('date_debut', 'desc')->first();
    }

    // Dates de début effectives (sessions réelles, repli sur date_event).
    // Utilisées pour l'affichage acheteur : email, confirmation, page billet.
    public function datesDebut(): Collection
    {
        $debuts = $this->relationLoaded('dates')
            ? $this->dates->pluck('date_debut')
            : $this->dates()->pluck('date_debut');

        $debuts = $debuts
            ->map(fn ($date) => Carbon::parse($date))
            ->sort()
            ->values();

        if ($debuts->isEmpty() && $this->date_event) {
            return collect([$this->date_event]);
        }

        return $debuts;
    }

    /**
     * État affiché par le badge du tableau de bord des agents.
     *
     * Même fenêtre que le scan : une session est « en cours » de son début
     * jusqu'à DUREE_SCAN_HEURES après. Sinon « a_venir » (avec le début de
     * la prochaine session) ou « termine ».
     *
     * @return array{etat: string, prochain_debut: ?string}
     */
    public function etatPourAgents(): array
    {
        $maintenant = now();
        $prochain = null;

        foreach ($this->datesDebut() as $debut) {
            $fin = $debut->copy()->addHours(self::DUREE_SCAN_HEURES);
            if ($debut->lte($maintenant) && $maintenant->lte($fin)) {
                return ['etat' => 'en_cours', 'prochain_debut' => null];
            }
            if ($debut->gt($maintenant) && ($prochain === null || $debut->lt($prochain))) {
                $prochain = $debut;
            }
        }

        if ($prochain !== null) {
            return ['etat' => 'a_venir', 'prochain_debut' => $prochain->toIso8601String()];
        }

        return ['etat' => 'termine', 'prochain_debut' => null];
    }

    // L'événement est-il terminé pour le scan ? On se base sur la fin de la
    // dernière fenêtre de scan (début + tolérance), et non sur l'heure de début :
    // une session qui commence la veille et finit après minuit reste scannable.
    public function scanTermine(): bool
    {
        $derniere = $this->derniereDate();

        if ($derniere) {
            return $derniere->finFenetreScan()->isPast();
        }

        return $this->date_event !== null
            && $this->date_event->copy()->addHours(self::DUREE_SCAN_HEURES)->isPast();
    }

    // Date de référence pour la clôture des ventes : dernière session réelle,
    // avec repli sur date_event pour les événements sans sessions détaillées.
    public function derniereDateVente(): ?\Illuminate\Support\Carbon
    {
        return $this->derniereDate()?->date_debut ?? $this->date_event;
    }

    public function joursAvecScansReussis(): Collection
    {
        $joursEvenement = $this->dates()
            ->pluck('date_debut')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->push($this->date_event->toDateString())
            ->unique()
            ->values();

        if ($joursEvenement->isEmpty()) {
            return collect();
        }

        return Log::query()
            ->where('type_operation', 'scan')
            ->where('details->resultat', 'valide')
            ->whereIn(\Illuminate\Support\Facades\DB::raw('DATE(created_at)'), $joursEvenement)
            ->whereHas('ticket', fn (Builder $query) => $query->where('evenement_id', $this->id))
            ->selectRaw('DATE(created_at) as jour_scan')
            ->distinct()
            ->pluck('jour_scan')
            ->map(fn ($jour) => (string) $jour);
    }

    public function aDesScansReussis(): bool
    {
        return Log::query()
            ->where('type_operation', 'scan')
            ->where('details->resultat', 'valide')
            ->whereHas('ticket', fn (Builder $query) => $query->where('evenement_id', $this->id))
            ->exists();
    }

    public function modificationGlobaleVerrouillee(): bool
    {
        if (! $this->aDesScansReussis()) {
            return false;
        }

        $derniereDate = $this->derniereDate();
        $finDerniereDate = $derniereDate
            ? $derniereDate->finFenetreScan()
            : $this->date_event->copy()->addHours(self::DUREE_SCAN_HEURES);

        return $finDerniereDate->copy()->addHours(12)->lte(now());
    }

    // Motif d'interdiction d'accès à l'espace de vente (statut ou événement passé).
    public function raisonBlocageAcces(): ?string
    {
        return match ($this->statut) {
            'annulé' => 'event_cancelled',
            'suspendu' => 'event_suspended',
            'brouillon' => 'event_draft',
            default => $this->evenementPasse() ? 'event_ended' : null,
        };
    }

    // Billetterie pas encore ouverte : fermée par l'organisateur et, si une date
    // d'ouverture est fixée, cette date n'est pas encore atteinte. Un événement
    // sans la colonne (anciens jeux de données) est considéré ouvert.
    // La billetterie ne s'ouvre que pour un organisateur dont le compte est actif.
    // Tant qu'il ne l'est pas (profil en cours de validation, mais aussi compte rejeté),
    // elle reste fermée ; à la validation elle s'ouvre toute seule, sans mise à jour.
    public function organisateurEnCoursDeValidation(): bool
    {
        $organisateur = $this->user;

        return $organisateur !== null && $organisateur->statut !== 'actif';
    }

    public function billetteriePasOuverte(): bool
    {
        if ($this->organisateurEnCoursDeValidation()) {
            return true;
        }

        if (($this->billetterie_ouverte ?? true) !== false) {
            return false;
        }

        return $this->billetterie_ouvre_le === null || $this->billetterie_ouvre_le->isFuture();
    }

    // Des billets ont déjà été réservés ou vendus (le compteur inclut les réservations).
    public function ventesDejaFaites(): bool
    {
        return (int) $this->quota_vendu > 0;
    }

    // Ce que voit le public : 'ouverte', 'bientot' (billetterie pas encore ouverte)
    // ou 'cloturee' (billetterie fermée alors que des billets ont déjà été vendus).
    public function etatVitrine(): string
    {
        if (! $this->billetteriePasOuverte()) {
            return 'ouverte';
        }

        if ($this->organisateurEnCoursDeValidation()
            || ($this->billetterie_ouvre_le !== null && $this->billetterie_ouvre_le->isFuture())) {
            return 'bientot';
        }

        return $this->ventesDejaFaites() ? 'cloturee' : 'bientot';
    }

    // Motif d'interdiction de vente : accès bloqué, billetterie pas ouverte, ventes fermées ou capacité nulle.
    public function raisonBlocageVente(): ?string
    {
        $acces = $this->raisonBlocageAcces();

        if ($acces !== null) {
            return $acces;
        }

        if ($this->billetteriePasOuverte()) {
            // Un seul interrupteur (billetterie fermée) : le motif dépend de la situation.
            return $this->etatVitrine() === 'cloturee' ? 'sales_closed' : 'sales_not_open';
        }

        if ($this->estComplet()) {
            return 'event_full';
        }

        return null;
    }

    // Phrase lisible pour l'organisateur : la vente est-elle ouverte, sinon pourquoi.
    public function etatVenteOrganisateur(): array
    {
        $raison = $this->raisonBlocageVente();

        if ($raison === null) {
            return ['ouverte' => true, 'raison' => 'La vente est ouverte.'];
        }

        $libelle = match ($raison) {
            'event_draft' => 'l\'événement est en brouillon (publiez-le).',
            'event_cancelled' => 'l\'événement est annulé.',
            'event_suspended' => 'l\'événement est suspendu.',
            'event_ended' => 'l\'événement est terminé.',
            'sales_not_open' => $this->organisateurEnCoursDeValidation()
                ? 'votre profil n\'est pas encore validé par PaxEvent (la vente s\'ouvrira à la validation).'
                : 'la billetterie est fermée'.($this->billetterie_ouvre_le ? ' (ouverture le '.$this->billetterie_ouvre_le->isoFormat('D MMM YYYY [à] HH[h]mm').').' : '.'),
            'sales_closed' => 'la billetterie est fermée (les ventes sont arrêtées).',
            'event_full' => 'toutes les places sont vendues.',
            default => 'la vente est indisponible.',
        };

        return ['ouverte' => false, 'raison' => 'La vente est fermée : '.$libelle];
    }

    public function ventesOuvertes(): bool
    {
        return $this->raisonBlocageVente() === null;
    }

    // Fin de la billetterie : 20 h après le début de la dernière session.
    public function finVente(): ?\Illuminate\Support\Carbon
    {
        return $this->derniereDateVente()?->copy()->addHours(self::DUREE_VENTE_APRES_DEBUT_HEURES);
    }

    // Événement passé pour la vente (et l'accès des agents) : 20 h après le
    // début de la dernière session, pas dès son heure de début.
    public function evenementPasse(): bool
    {
        $fin = $this->finVente();

        return $fin !== null && $fin->isPast();
    }

    // Session (jour) à utiliser pour le scan à l'instant présent.
    // 1) une session dont la fenêtre contient now() (y compris celles qui
    //    commencent la veille et se terminent après minuit) ;
    // 2) sinon la prochaine session du jour (message « pas encore commencée ») ;
    // 3) sinon la dernière session commencée aujourd'hui (message « terminée »).
    public function jourScanActuel(): ?EvenementDate
    {
        $maintenant = now();

        $enCours = $this->dates()
            ->where('date_debut', '<=', $maintenant)
            ->where('date_debut', '>=', $maintenant->copy()->subHours(self::DUREE_SCAN_HEURES))
            // Fenêtres de 20 h : deux sessions rapprochées peuvent se chevaucher,
            // on retient la plus récente déjà commencée.
            ->reorder('date_debut', 'desc')
            ->first();

        if ($enCours) {
            return $enCours;
        }

        $aVenir = $this->dates()
            ->where('date_debut', '>', $maintenant)
            ->where('date_debut', '<=', $maintenant->copy()->endOfDay())
            ->orderBy('date_debut')
            ->first();

        if ($aVenir) {
            return $aVenir;
        }

        return $this->dates()
            ->where('date_debut', '<=', $maintenant)
            ->where('date_debut', '>=', $maintenant->copy()->startOfDay())
            ->orderByDesc('date_debut')
            ->first();
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class);
    }

    public function agentsVentes(): HasMany
    {
        return $this->hasMany(AgentVente::class, 'evenement_id');
    }

    // Seuil mobile money atteint pour débloquer les ventes espèces (15 % de la capacité)
    public const SEUIL_ESPECES_PCT = 15;

    // Commission effective : spécifique (événement) > défaut (organisateur) > taux global du super admin (5 % au départ)
    public function commissionEffective(): float
    {
        return (float) ($this->commission_pourcentage ?? $this->user?->commission_pourcentage ?? Setting::commissionParDefaut());
    }

    /**
     * Les liens des affiliés fonctionnent-ils ? Oui si le co-parrainage est
     * actif, ou s'il était déjà désactivé avant que la désactivation ne coupe
     * les liens (voir la migration liens_affiliation_maintenus).
     */
    public function liensAffiliationOuverts(): bool
    {
        return $this->co_parrainage_actif || $this->liens_affiliation_maintenus;
    }

    public function cashbackPourcentage(): float
    {
        return (float) ($this->cashback_pourcentage ?? 0);
    }

    /**
     * Part de la commission d'affiliation rendue à l'acheteur (0 à 1). Elle est
     * propre à l'événement : 25 % pour les co-parrainages ouverts depuis la mise
     * en place du cashback, 0 pour ceux qui étaient déjà en cours.
     */
    public function partCashback(): float
    {
        $commission = (float) ($this->co_parrainage_pourcentage ?? 0);
        $cashback = $this->cashbackPourcentage();
        if ($commission <= 0 || $cashback <= 0) {
            return 0.0;
        }

        // Évite de propager l'arrondi du taux enregistré (0,63 pour 2,5 %)
        return abs(AffiliationService::tauxCashback($commission) - $cashback) < 0.001
            ? AffiliationService::PART_CASHBACK
            : min(1.0, $cashback / $commission);
    }

    /** Ce qu'un nouvel affilié toucherait sur cet événement (points de %). */
    public function tauxNetAffilie(): float
    {
        return AffiliationService::tauxNetAffilie((float) ($this->co_parrainage_pourcentage ?? 0), $this->partCashback());
    }

    /**
     * Le choix « qui paie la commission » est figé dès qu'un billet payant est
     * vendu ou en cours de paiement : tous les acheteurs paient pareil et le
     * montant attendu d'un paiement ne change pas en route.
     */
    public function partCommissionVerrouillee(): bool
    {
        return $this->tickets()
            ->whereNull('lot_physique_id')
            ->where('montant', '>', 0)
            ->whereIn('statut_paiement', ['payé', 'remboursé', 'en_attente'])
            ->exists();
    }

    /**
     * Le régime à 4 % (réparti selon commission_part_acheteur) ne s'applique
     * qu'aux événements créés après sa mise en place. Les événements plus
     * anciens gardent leur taux, à la charge de l'organisateur.
     */
    public function commissionNouvelleRegle(): bool
    {
        // Attribut absent (schéma de test réduit ou objet non encore chargé) :
        // on considère qu'il s'agit d'un nouvel événement.
        if (! array_key_exists('commission_nouvelle_regle', $this->attributes)) {
            return true;
        }

        return (bool) $this->commission_nouvelle_regle;
    }

    public function ventesEspecesActivees(): bool
    {
        if ($this->gratuit) {
            return true;
        }

        // Contrôle superadmin : spécifique (événement) > défaut (organisateur) > règle 15 %
        $statut = $this->ventes_especes ?? $this->user?->ventes_especes;

        if ($statut === 'toujours') {
            return true;
        }

        if ($statut === 'jamais') {
            return false;
        }

        $seuil = (int) ceil($this->capacite * self::SEUIL_ESPECES_PCT / 100);

        if ($seuil <= 0) {
            return true;
        }

        $vendusEnLigne = $this->tickets()
            ->where('statut_paiement', 'payé')
            ->where('methode_paiement', '!=', 'especes')
            ->where('methode_paiement', '!=', 'cash')
            ->whereNotNull('methode_paiement')
            ->count();

        return $vendusEnLigne >= $seuil;
    }

    // Les ventes espèces sont-elles explicitement bloquées par un superadmin ?
    public function ventesEspecesBloqueesSuperadmin(): bool
    {
        if ($this->gratuit) {
            return false;
        }

        return ($this->ventes_especes ?? $this->user?->ventes_especes) === 'jamais';
    }

    // Statut effectif pour l'affichage superadmin : événement passé (même règle
    // que la vente : 20 h après le début de la dernière session), sauf annulé
    public function statutEffectif(): string
    {
        if ($this->evenementPasse() && $this->statut !== 'annulé') {
            return 'passé';
        }

        return $this->statut;
    }

    // Limite d'agents de vente : vide = 2 (défaut), 0 = illimité
    public function limiteAgentsVente(): ?int
    {
        $attribution = $this->attributionAgents();
        if ($attribution) {
            return $attribution->nbAgentsVente();
        }

        if ($this->max_agents_vente === 0) {
            return null; // illimité
        }

        return $this->max_agents_vente ?? 2;
    }

    // Limite d'agents de scan : attribution superadmin > valeur de l'événement (vide = 2, 0 = illimité)
    public function limiteAgentsScan(): ?int
    {
        $attribution = $this->attributionAgents();
        if ($attribution) {
            return $attribution->nbAgentsScan();
        }

        if ($this->max_agents_scan === 0) {
            return null; // illimité
        }

        return $this->max_agents_scan ?? 2;
    }

    // Attribution superadmin (spécifique à l'événement sinon globale au dashboard de l'organisateur)
    public function attributionAgents(): ?AttributionAgent
    {
        return AttributionAgent::where('user_id', $this->user_id)
            ->where(fn ($q) => $q->where('evenement_id', $this->id)->orWhereNull('evenement_id'))
            ->orderByRaw('evenement_id IS NULL') // spécifique d'abord, dashboard ensuite
            ->first();
    }

    // Nombre de tickets vendus en ligne (hors espèces) pour le suivi du seuil
    public function ticketsEnLigneCount(): int
    {
        return $this->tickets()
            ->where('statut_paiement', 'payé')
            ->where('methode_paiement', '!=', 'especes')
            ->where('methode_paiement', '!=', 'cash')
            ->whereNotNull('methode_paiement')
            ->count();
    }

    // Nombre de tickets nécessaires pour atteindre le seuil
    public function ticketsRestantsSeuil(): int
    {
        $seuil = (int) ceil($this->capacite * self::SEUIL_ESPECES_PCT / 100);
        $vendus = $this->ticketsEnLigneCount();

        return max(0, $seuil - $vendus);
    }
}
