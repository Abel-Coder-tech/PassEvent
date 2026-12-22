<?php

namespace App\Models;

use App\Services\CommissionAcheteur;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, SoftDeletes;

    // Statut d'un compte placé dans la corbeille (invisible, connexion impossible)
    public const STATUT_SUPPRIME = 'supprime';

    /**
     * Met le compte à la corbeille : rien n'est effacé (événements, ventes, retraits…),
     * le compte est masqué et ne peut plus se connecter. Restaurable avec restaurerDeLaCorbeille().
     */
    public function mettreALaCorbeille(?string $par = null): void
    {
        $this->statut_avant_suppression = $this->statut;
        $this->statut = self::STATUT_SUPPRIME;
        $this->supprime_par = $par;
        $this->save();
        $this->tokens()->delete(); // déconnecte les sessions API éventuelles
        $this->delete();
    }

    // Restaure un compte de la corbeille avec le statut qu'il avait avant
    public function restaurerDeLaCorbeille(): void
    {
        $this->restore();
        $this->statut = $this->statut_avant_suppression ?: 'suspendu';
        $this->statut_avant_suppression = null;
        $this->supprime_par = null;
        $this->save();
    }

    public const ROLES_EQUIPE = [
        'validateur' => [
            'libelle' => 'Validateur',
            'description' => 'Validation des comptes organisateurs et des retraits de fonds',
            'icone' => 'bi-person-check-fill',
        ],
        'support_client' => [
            'libelle' => 'Support client',
            'description' => 'Sujets commerciaux : commissions, contrats, partenariats',
            'icone' => 'bi-headset',
        ],
        'assistant_technique' => [
            'libelle' => 'Assistant technique',
            'description' => 'Problèmes de connexion, inscriptions, émission de tickets, bugs',
            'icone' => 'bi-tools',
        ],
    ];

    // Permissions fines disponibles pour chaque role : cle => libelle affiche dans la case a cocher
    public const ACCES_PAR_ROLE = [
        'validateur' => [
            'organisateurs.consulter' => 'Page Organisateurs',
            'organisateurs.valider' => 'Valider / rejeter un compte',
            'organisateurs.suspendre' => 'Suspendre / réactiver un compte',
            'organisateurs.supprimer' => 'Supprimer un compte',
            'retraits.consulter' => 'Page Retraits',
            'retraits.traiter' => 'Approuver / confirmer un retrait',
            'retraits.rejeter' => 'Rejeter un retrait',
            'remboursements.consulter' => 'Page Remboursements',
            'remboursements.traiter' => 'Traiter un remboursement',
        ],
        'support_client' => [
            'notifications.consulter' => 'Page Notifications',
            'notifications.repondre' => 'Répondre aux messages',
            'notifications.supprimer' => 'Supprimer une notification',
        ],
        'assistant_technique' => [
            'support.consulter' => 'Page Support technique',
            'support.verifier' => 'Vérifier une transaction',
            'support.confirmer' => 'Confirmer un paiement',
            'support.recreeer' => 'Recréer un ticket',
            'support.renvoyer' => 'Renvoyer l\'email d\'un ticket',
            'support.rembourser' => 'Rembourser un achat',
            'support.supprimer' => 'Supprimer un ticket',
            'notifications.consulter' => 'Page Notifications',
        ],
    ];

    protected $fillable = [
        'interne',
        'nom',
        'prenom',
        'organisation',
        'telephone',
        'facebook_url',
        'instagram_url',
        'tiktok_url',
        'twitter_url',
        'youtube_url',
        'linkedin_url',
        'website_url',
        'email',
        'description',
        'avatar',
        'mot_de_passe',
        'role',
        'permissions',
        'must_change_password',
        'google_only',
        'notif_email_evenement',
        'notif_email_ticket',
        'notif_email_paiement',
        'notif_scan',
        'code_acces_scan',
        'pseudo',
        'statut',
        'type',
        'type_detail',
        'fonction',
        'nom_representant',
        'document_justificatif',
        'document_cip',
        'signature',
        'numero_rc',
        'numero_cip',
        'contrat_telecharge_le',
        'cree_par_paxevent',
        'contrat_genere_le',
        'contrat_chemin',
        'contrat_transmis_le',
        'contrat_transmis_canal',
        'contrat_transmis_par',
        'contrat_signe_chemin',
        'mandat_actif',
        'mandat_accorde_le',
        'mandat_mode',
        'mandat_pdf_chemin',
        'mandat_justificatif_chemin',
        'mandat_enregistre_par',
        'mandat_retire_le',
        'mandat_retire_par',
        'ventes_especes',
        'commission_pourcentage',
        'commission_physique',
    ];

    protected $hidden = [
        'mot_de_passe',
        'remember_token',
    ];

    // Compte propriétaire des événements internes du super admin.
    // Il ne se connecte jamais (mot de passe aléatoire, connexion refusée) et
    // n'apparaît pas dans les listes d'organisateurs.
    public static function compteInterne(): self
    {
        return self::firstOrCreate(
            ['email' => 'evenements-internes@paxevent.com'],
            [
                'nom' => 'PaxEvent',
                'prenom' => 'Événements internes',
                'mot_de_passe' => bcrypt(\Illuminate\Support\Str::random(40)),
                'role' => 'admin',
                'statut' => 'actif',
                'interne' => true,
            ]
        );
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'interne' => 'boolean',
            'notif_email_evenement' => 'boolean',
            'notif_email_ticket' => 'boolean',
            'notif_email_paiement' => 'boolean',
            'notif_scan' => 'boolean',
            'commission_pourcentage' => 'float',
            'commission_physique' => 'float',
            'permissions' => 'array',
            'must_change_password' => 'boolean',
            'google_only' => 'boolean',
            'cree_par_paxevent' => 'boolean',
            'contrat_genere_le' => 'datetime',
            'contrat_transmis_le' => 'datetime',
            'mandat_actif' => 'boolean',
            'mandat_accorde_le' => 'datetime',
            'mandat_retire_le' => 'datetime',
            'tutoriel_vu_le' => 'datetime',
            'premier_rappel_envoye_le' => 'datetime',
        ];
    }

    public function getAuthPassword()
    {
        return $this->mot_de_passe;
    }

    public function estEquipe(): bool
    {
        return $this->role === 'equipe';
    }

    // Statuts d'un organisateur dont le profil n'est pas encore validé par PaxEvent.
    public const STATUTS_EN_COURS_DE_VALIDATION = ['incomplet', 'en_attente', 'corrections_demandees', 'corrections_apportees'];

    public function profilEnCoursDeValidation(): bool
    {
        return in_array($this->statut, self::STATUTS_EN_COURS_DE_VALIDATION, true);
    }

    /**
     * Profil et pièces justificatives validés par PaxEvent.
     * Le passage au statut « actif » se fait après approbation du superadmin,
     * une fois les documents soumis (voir SuperAdminController::approuverOrganisateur).
     */
    public function profilVerifie(): bool
    {
        return $this->statut === 'actif' && $this->role === 'admin' && (bool) $this->type;
    }

    // Un organisateur peut créer et publier ses événements dès l'inscription ;
    // tant que son profil n'est pas validé, leur billetterie reste fermée.
    public function peutCreerEvenement(): bool
    {
        return $this->statut === 'actif' || $this->profilEnCoursDeValidation();
    }

    public function estSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function aRole(string ...$slugs): bool
    {
        if ($this->estSuperAdmin()) {
            return true;
        }

        $role = $this->roleEquipe();

        foreach ($slugs as $slug) {
            if ($slug === $role) {
                return true;
            }
        }

        return false;
    }

    // Slug du role unique du membre (null si non defini). Compat ancien format [slugs].
    public function roleEquipe(): ?string
    {
        $p = $this->permissions;

        if (is_array($p) && isset($p['role'])) {
            return isset(self::ROLES_EQUIPE[$p['role']]) ? $p['role'] : null;
        }

        if (is_array($p) && $p !== []) {
            $ancien = array_values($p)[0];

            return isset(self::ROLES_EQUIPE[$ancien]) ? $ancien : null;
        }

        return null;
    }

    // Cles d'acces fines du membre. Ancien format : tous les acces du role par defaut.
    public function accesEquipe(): array
    {
        $p = $this->permissions;

        if (is_array($p) && isset($p['acces'])) {
            return array_values(array_intersect(
                (array) $p['acces'],
                array_keys(self::ACCES_PAR_ROLE[$this->roleEquipe() ?? ''] ?? [])
            ));
        }

        $role = $this->roleEquipe();

        return $role ? array_keys(self::ACCES_PAR_ROLE[$role] ?? []) : [];
    }

    // Verifie une ou plusieurs cles d'acces fines (au moins une suffit)
    public function peut(string ...$cles): bool
    {
        if ($this->estSuperAdmin()) {
            return true;
        }

        $acces = $this->accesEquipe();

        foreach ($cles as $cle) {
            if (in_array($cle, $acces, true)) {
                return true;
            }
        }

        return false;
    }

    public function libelleRoleEquipe(): string
    {
        $role = $this->roleEquipe();

        return $role ? (self::ROLES_EQUIPE[$role]['libelle'] ?? $role) : 'Aucun rôle';
    }

    public function evenements(): HasMany
    {
        return $this->hasMany(Evenement::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function numerosRetrait(): HasMany
    {
        return $this->hasMany(NumeroRetrait::class);
    }

    public function demandesModificationTarif(): HasMany
    {
        return $this->hasMany(DemandeModificationTarif::class, 'user_id');
    }

    public function lotsPhysiques(): HasMany
    {
        return $this->hasMany(LotPhysique::class, 'user_id');
    }

    public function demandesRemboursement(): HasMany
    {
        return $this->hasMany(DemandeRemboursement::class, 'organisateur_id');
    }

    // Libellé du type de profil, identique dans les paramètres et les statistiques
    public function getTypeLibelleAttribute(): string
    {
        return match ($this->type) {
            'universitaire' => 'Universitaire',
            'particulier' => 'Particulier',
            'organisation' => match ($this->type_detail) {
                'association' => 'Association / ONG',
                'entreprise' => 'Entreprise',
                default => 'Organisation',
            },
            'professionnel' => 'Professionnel',
            default => $this->type ? ucfirst($this->type) : 'Non renseigné',
        };
    }

    // Nom montré au public : une entreprise apparaît sous son nom, jamais sous
    // celui de son représentant.
    public function nomPublic(): string
    {
        $entreprise = $this->estEntreprise() ? trim((string) $this->organisation) : '';

        return $entreprise !== '' ? $entreprise : trim((string) $this->nom);
    }

    public function estEntreprise(): bool
    {
        return $this->type === 'organisation' && $this->type_detail === 'entreprise';
    }

    // Initiales de l'avatar, tirées du même nom que celui affiché
    public function initialesPubliques(): string
    {
        $nom = $this->nomPublic();
        $mots = $nom !== trim((string) $this->nom)
            ? preg_split('/\s+/u', $nom, -1, PREG_SPLIT_NO_EMPTY)
            : [trim((string) $this->prenom), $nom];

        return mb_strtoupper(implode('', array_map(fn ($mot) => mb_substr($mot, 0, 1), array_slice($mots, 0, 2))));
    }

    public function getSoldeAttribute(): float
    {
        return $this->soldeHorsDemande();
    }

    // Solde servant à couvrir un remboursement. La demande examinée est exclue
    // des déductions : sinon elle serait comptée deux fois.
    public function soldeHorsDemande(?DemandeRemboursement $demande = null): float
    {
        $stats = $this->statsFinancieres();
        $enCours = DemandeRemboursement::where('organisateur_id', $this->id)
            ->whereIn('statut', ['en_attente', 'en_cours'])
            ->when($demande, fn ($q) => $q->whereKeyNot($demande->id))
            ->sum('montant_total');
        // Seule la part de commission à la charge de l'organisateur est déduite.
        $retires = Withdrawal::where('user_id', $this->id)
            ->whereIn('status', ['en_attente', 'en_cours', 'payé'])
            ->sum('montant');

        return max(0, $stats['totalTickets'] - $enCours - $stats['commissionOrganisateur']
            - ($stats['commissionPhysiqueAjustee'] ?? 0) - $retires);
    }

    // Commission par défaut de l'organisateur (null = taux global du super admin, 5 % au départ)
    public function commissionPourcentage(): float
    {
        return (float) ($this->commission_pourcentage ?? Setting::commissionParDefaut());
    }

    public function commissionPhysiquePourcentage(): float
    {
        return (float) ($this->commission_physique
            ?? Setting::getFloat('commission_physique', LotPhysique::TAUX_AUTO));
    }

    // Statistiques financières de l'organisateur avec commissions effectives par événement
    // Solde retirable par l'organisateur (Mobile Money encaissé par PaxEvent,
    // moins commissions et retraits en attente / en cours / payés).
    // Billets Mobile Money encore payés visés par une demande de remboursement
    // ouverte : cet argent doit rester chez PaxEvent. Les billets en espèces
    // n'entrent pas dans le solde retirable ; un billet visé par deux demandes
    // ne compte qu'une fois.
    public function remboursementsEnCours(): float
    {
        return (float) Ticket::where('statut_paiement', 'payé')
            ->whereNull('lot_physique_id')
            ->where(fn ($q) => $q->whereNull('methode_paiement')->orWhereNotIn('methode_paiement', ['cash', 'especes']))
            ->whereIn('id', DB::table('demande_remboursement_ticket')
                ->join('demandes_remboursement', 'demandes_remboursement.id', '=', 'demande_remboursement_ticket.demande_remboursement_id')
                ->where('demandes_remboursement.organisateur_id', $this->id)
                ->whereIn('demandes_remboursement.statut', ['en_attente', 'en_cours'])
                ->select('demande_remboursement_ticket.ticket_id'))
            ->sum('montant');
    }

    public function soldeRetrait(): array
    {
        $stats = $this->statsFinancieres();

        $totalTickets = $stats['totalTickets'];
        $mobileRecettes = $stats['mobileRecettes'];
        $cashRecettes = $stats['cashRecettes'];

        $commissionTotale = $stats['commissionTotale'];

        // Commission à la charge de l'organisateur (sa part sur le Mobile Money,
        // tout sur les espèces) : prélevée sur le solde Mobile Money retirable.
        // La part payée par l'acheteur ne touche jamais ce solde.
        $commissionImputee = $mobileRecettes > 0 ? $stats['commissionOrganisateur'] : 0;

        // Inclut les retraits en_attente, en_cours ET payé pour bloquer les doubles retraits
        $totalRetraits = (float) Withdrawal::where('user_id', $this->id)
            ->whereIn('status', ['en_attente', 'en_cours', 'payé'])
            ->sum('montant');

        // Commissions des affiliés : toujours dues par l'organisateur
        $commissionAffiliation = $stats['commissionAffiliation'];

        $remboursementsEnCours = $this->remboursementsEnCours();

        $soldeDisponible = max(0, $mobileRecettes - $commissionImputee - $commissionAffiliation
            - ($stats['commissionPhysiqueAjustee'] ?? 0) - $totalRetraits - $remboursementsEnCours);

        return [
            'totalTickets' => $totalTickets,
            'mobileRecettes' => $mobileRecettes,
            'cashRecettes' => $cashRecettes,
            'commissionTotale' => $commissionTotale,
            'commissionAcheteur' => $stats['commissionAcheteur'],
            'commissionOrganisateur' => $stats['commissionOrganisateur'],
            'commissionImputee' => $commissionImputee,
            'commissionAffiliation' => $commissionAffiliation,
            'totalRetraits' => $totalRetraits,
            'retraitsPayes' => (float) Withdrawal::where('user_id', $this->id)->where('status', 'payé')->sum('montant'),
            'retraitsEnCours' => (float) Withdrawal::where('user_id', $this->id)->whereIn('status', ['en_attente', 'en_cours'])->sum('montant'),
            'remboursementsEnCours' => $remboursementsEnCours,
            'soldeDisponible' => $soldeDisponible,
        ];
    }

    public function statsFinancieres(): array
    {
        $evenementsIds = $this->evenements()->pluck('id');
        $evenements = Evenement::whereIn('id', $evenementsIds)->with('user')->get()->keyBy('id');
        $tickets = Ticket::whereIn('evenement_id', $evenementsIds)
            ->where('statut_paiement', 'payé')
            ->whereNull('lot_physique_id')
            ->with('evenement')
            ->get(['evenement_id', 'montant', 'cashback_montant', 'affiliation_pourcentage', 'methode_paiement', 'source']);

        $totalTickets = (float) $tickets->sum('montant');
        $mobileRecettes = (float) $tickets->whereNotIn('methode_paiement', ['cash', 'especes'])->sum('montant');
        $cashRecettes = $totalTickets - $mobileRecettes;

        // Commission PaxEvent sur les e-tickets : la part de l'acheteur s'est
        // ajoutée à son total ; celle de l'organisateur se déduit de ses recettes,
        // y compris sur ses billets remboursés.
        $commissionAcheteur = CommissionAcheteur::surCollection($tickets);
        $commissionOrganisateur = CommissionAcheteur::surCollectionOrganisateur($tickets)
            + CommissionAcheteur::conserveeSurRembourses($evenements)->sum();
        $commissionTotale = $commissionAcheteur + $commissionOrganisateur;

        // Commissions des affiliés (co-parrainage) : à la charge de l'organisateur,
        // donc retirées de son net. Toutes sont dues sauf celles annulées
        // (en attente, disponibles ou déjà versées à l'affilié).
        $commissionAffiliation = (float) AffiliateCommission::whereIn('evenement_id', $evenementsIds)
            ->where('statut', '!=', 'annule')
            ->sum('montant');

        // Tickets physiques (lots) : comptés à part, commission attendue séparée
        $physique = $this->statsPhysiques();

        return [
            'totalTickets' => round($totalTickets, 2),
            'mobileRecettes' => round($mobileRecettes, 2),
            'cashRecettes' => round($cashRecettes, 2),
            'commissionTotale' => round($commissionTotale, 2),
            'commissionAcheteur' => round($commissionAcheteur, 2),
            'commissionOrganisateur' => round($commissionOrganisateur, 2),
            'commissionAffiliation' => round($commissionAffiliation, 2),
            'physiqueRecettes' => $physique['valeur'],
            'commissionPhysique' => $physique['commissionAttendue'],
            'physiqueQuantite' => $physique['quantite'],
            'commissionPhysiquePayee' => $physique['commissionPayee'],
            'commissionPhysiqueTotale' => $physique['commissionTotale'],
            'commissionPhysiqueAjustee' => $physique['commissionAjustee'],
        ];
    }

    // Statistiques des tickets physiques (lots) de l'organisateur.
    // Seuls les tickets valides (payés, hors annulés) comptent. La commission
    // « attendue » exclut les lots prépayés (auto-génération / demande) dont la
    // commission a déjà été réglée via FedaPay, comptée séparément en « payée ».
    public function statsPhysiques(): array
    {
        $evenementIds = $this->evenements()->pluck('id');

        $tickets = Ticket::whereIn('evenement_id', $evenementIds)
            ->whereNotNull('lot_physique_id')
            ->where('statut_paiement', 'payé')
            ->where('annule', false)
            ->get(['evenement_id', 'montant', 'lot_physique_id', 'utilise']);

        $lots = LotPhysique::with('evenement.user')
            ->where('user_id', $this->id)
            ->get()
            ->keyBy('id');

        $valeur = 0.0;
        $commissionAttendue = 0.0;

        foreach ($tickets as $ticket) {
            $valeur += (float) $ticket->montant;

            $lot = $lots->get($ticket->lot_physique_id);

            // Lot prépayé : commission de génération déjà réglée (FedaPay)
            if ($lot && $lot->reference_paiement !== null) {
                continue;
            }

            $taux = $lot?->commissionEffective() ?? Setting::commissionParDefaut();
            $commissionAttendue += (float) $ticket->montant * $taux / 100;
        }

        // Commission déjà réglée : tout lot dont le paiement FedaPay est confirmé
        // (auto-génération comme demande). Le paiement précède toujours la génération.
        $lotsPayes = LotPhysique::where('user_id', $this->id)
            ->whereNotNull('reference_paiement')
            ->whereNotNull('fedapay_transaction_id');
        $commissionPayee = round((float) (clone $lotsPayes)->sum('montant_commission'), 2);
        $physiqueAjustee = round((float) (clone $lotsPayes)->sum('commission_ajustee'), 2);

        return [
            'quantite' => $tickets->count(),
            'scannes' => (int) $tickets->where('utilise', true)->count(),
            'valeur' => round($valeur, 2),
            'commissionAttendue' => round($commissionAttendue, 2),
            'commissionPayee' => round($commissionPayee + $physiqueAjustee, 2),
            'commissionTotale' => round($commissionAttendue + $commissionPayee + $physiqueAjustee, 2),
            'commissionAjustee' => $physiqueAjustee,
        ];
    }
}
