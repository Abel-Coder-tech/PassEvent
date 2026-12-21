<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class LotPhysique extends Model
{
    protected $table = 'lots_physiques';

    // Taux de commission par défaut des tickets physiques
    public const TAUX_AUTO = 5.0;

    // Nouvelle grille : taux selon la capacité déclarée de l'événement.
    public const SEUIL_GRAND_EVENEMENT = 500;

    public const TAUX_PETIT_EVENEMENT = 3.0;

    public const TAUX_GRAND_EVENEMENT = 2.0;

    public const FORMAT_BRACELET = 'br';

    public const PRIX_FEUILLE_A4 = 265.0;

    public const PRIX_BRACELET_TYVEEK = 150.0;

    // Taille maximale d'un visuel de ticket (10 Mo), partagée par le serveur et le navigateur.
    public const TAILLE_MAX_TEMPLATE_OCTETS = 10485760;
    public const TAILLE_MAX_TEMPLATE_KO = 10240;

    // Format de ticket sur mesure (dimensions personnalisées en mm)
    public const FORMAT_CUSTOM = 'custom';

    // Préfixe de référence des commandes issues d'une demande au super admin
    public const PREFIXE_DEMANDE = 'LOTDEM-';

    // Cycle de vie d'un lot « demande au super admin » (génération manuelle)
    public const STATUT_GENERE = 'genere'; // Lot créé par le super admin, pas encore préparé
    public const STATUT_ATTENTE_PAIEMENT = 'en_attente_paiement';
    public const STATUT_PAYE = 'paye';
    public const STATUT_PRET = 'pret';
    public const STATUT_TRANSMIS = 'transmis';

    // Libellés et couleurs des statuts (espace organisateur + super admin)
    public const STATUTS = [
        self::STATUT_GENERE => ['label' => 'Généré — à préparer', 'couleur' => '#6c757d'],
        self::STATUT_ATTENTE_PAIEMENT => ['label' => 'Paiement en attente', 'couleur' => '#f59e0b'],
        self::STATUT_PAYE => ['label' => 'Payé — QR à générer', 'couleur' => '#6f42c1'],
        self::STATUT_PRET => ['label' => 'Prêt à transmettre', 'couleur' => '#0d6efd'],
        self::STATUT_TRANSMIS => ['label' => 'Transmis', 'couleur' => '#198754'],
    ];

    protected $fillable = [
        'user_id',
        'evenement_id',
        'tarif_id',
        'commission_pourcentage',
        'commission_tranches',
        'commission_capacite_reference',
        'commission_provisoire',
        'commission_revisee_le',
        'nom',
        'quantite',
        'statut',
        'auto_genere',
        'externe',
        'nom_evenement',
        'montant_commission',
        'commission_ajustee',
        'montant_impression',
        'email_reception',
        'fedapay_transaction_id',
        'reference_paiement',
        'download_count',
        'transmis_at',
        'template_path',
        'template_zoom',
        'qr_x',
        'qr_y',
        'qr_size',
        'pdf_par_page',
        'format',
        'largeur_personnalisee',
        'hauteur_personnalisee',
    ];

    // Formats de tickets physiques (taille nominale → slot A4 avec marges/gouttières)
    public const FORMATS = [
        's1' => [
            'label' => 'Standard (14×5)',
            'largeur' => 137, // mm (slot, ratio 2.8:1 préservé)
            'hauteur' => 49,
            'orientation' => 'landscape',
            'colonnes' => 2,
            'lignes' => 4,
            'qr_defaut' => 30,
        ],
        's2' => [
            'label' => 'Standard 2 (14×7)',
            'largeur' => 132,
            'hauteur' => 66,
            'orientation' => 'landscape',
            'colonnes' => 2,
            'lignes' => 3,
            'qr_defaut' => 34,
        ],
        'v1' => [
            'label' => 'VIP (18×7)',
            'largeur' => 180,
            'hauteur' => 70,
            'orientation' => 'portrait',
            'colonnes' => 1,
            'lignes' => 3,
            'qr_defaut' => 48,
        ],
        'v2' => [
            'label' => 'VIP 2 (9,9×7)',
            'largeur' => 99,
            'hauteur' => 70,
            'orientation' => 'portrait',
            'colonnes' => 1,
            'lignes' => 3,
            'qr_defaut' => 42,
        ],
        // A5 paysage (21 × 14,8) : 2 tickets empilés sur une page A4 portrait,
        // avec une ligne de découpe horizontale au milieu. Le slot est très
        // légèrement réduit pour rester dans la marge de 4 mm et la gouttière.
        'a5' => [
            'label' => 'A5 (21 × 14,8)',
            'largeur' => 202,
            'hauteur' => 143,
            'orientation' => 'landscape',
            'page_orientation' => 'portrait',
            'colonnes' => 1,
            'lignes' => 2,
            'qr_defaut' => 50,
        ],
        // Bracelet Tyvek : visuel 22 × 1,9 cm + 3 cm blancs = 25 × 1,9 cm. 10 bracelets
        // remplissent exactement la feuille de 25 × 19 cm : ni marge, ni espace, ni ligne de coupe.
        // La zone blanche a une taille fixe : c'est la zone des autres formats tournée
        // d'un quart de tour (QR 13,7 mm, code pass vertical à l'intérieur, à droite).
        // Largeur = 0,25 + 13,7 + 0,1 + 3,3 + 1,65 = 19 mm ; hauteur = 13,7 + 2 × 0,25.
        'br' => [
            'label' => 'Bracelet (22×1,9)',
            'largeur' => 220,
            'hauteur' => 19,
            'orientation' => 'landscape',
            'colonnes' => 1,
            'lignes' => 10,
            'qr_defaut' => 13.7,
            'zone_fixe' => ['largeur' => 19.0, 'hauteur' => 14.2],
            'code_vertical' => true,
            'qr_x_defaut' => 10.2, // zone à ~1 cm du bord gauche
            'qr_y_defaut' => 2.65, // zone centrée verticalement ((19 − 14,2) / 2 + 0,25)
            // Bande blanche de 3 cm à droite du visuel pour le pliage :
            // le bracelet fait 25 cm au total, soit toute la largeur de la feuille.
            'largeur_totale' => 250,
            'alignement' => 'gauche',
            // Feuille Tyvek sur mesure (pas un A4) : 10 × 19 mm = 190 mm, bord à bord
            'page' => ['largeur' => 250, 'hauteur' => 190],
            'marge' => 0,
            'gouttiere' => 0,   // bracelets collés les uns aux autres
            'sans_coupe' => true, // feuille prédécoupée : aucune ligne de coupe imprimée
        ],
    ];

    // Position par défaut du QR (mm) : celle du format, sinon centrée dans le ticket
    public static function qrPositionDefaut(array $format, float $qrSize): array
    {
        return [
            $format['qr_x_defaut'] ?? round(($format['largeur'] - $qrSize) / 2),
            $format['qr_y_defaut'] ?? round(($format['hauteur'] - $qrSize) / 2),
        ];
    }

    protected function casts(): array
    {
        return [
            'quantite' => 'integer',
            'download_count' => 'integer',
            'commission_pourcentage' => 'decimal:2',
            'commission_tranches' => 'array',
            'auto_genere' => 'boolean',
            'externe' => 'boolean',
            'montant_commission' => 'decimal:2',
            'commission_ajustee' => 'decimal:2',
            'montant_impression' => 'decimal:2',
            'commission_capacite_reference' => 'integer',
            'commission_provisoire' => 'boolean',
            'commission_revisee_le' => 'datetime',
            'transmis_at' => 'datetime',
            'qr_x' => 'float',
            'qr_y' => 'float',
            'qr_size' => 'float',
            'template_zoom' => 'integer',
            'pdf_par_page' => 'integer',
            'format' => 'string',
            'largeur_personnalisee' => 'float',
            'hauteur_personnalisee' => 'float',
        ];
    }

    // Détails du format choisi (fallback s1)
    public function formatDetails(): array
    {
        if ($this->format === self::FORMAT_CUSTOM) {
            $def = self::formatPersonnalise(
                (float) ($this->largeur_personnalisee ?? 0),
                (float) ($this->hauteur_personnalisee ?? 0)
            );
            if ($def !== null) {
                return $def;
            }
        }

        $format = isset(self::FORMATS[$this->format]) ? $this->format : 's1';

        return self::FORMATS[$format];
    }

    // Le ticket (mm) tient-il sur une feuille A4, marges de 4 mm comprises ?
    public static function tientSurA4(float $largeur, float $hauteur): bool
    {
        $grand = max($largeur, $hauteur);
        $petit = min($largeur, $hauteur);

        return $grand <= 289 && $petit <= 202;
    }

    // Construit le gabarit d'un ticket aux dimensions personnalisées (mm), calé sur une page A4
    public static function formatPersonnalise(float $largeur, float $hauteur): ?array
    {
        $largeur = round($largeur, 1);
        $hauteur = round($hauteur, 1);

        if ($largeur < 1 || $hauteur < 1) {
            return null;
        }

        $orientation = $largeur >= $hauteur ? 'landscape' : 'portrait';
        $pageLargeur = $orientation === 'landscape' ? 297 : 210;
        $pageHauteur = $orientation === 'landscape' ? 210 : 297;

        // Mêmes marges / gouttières que le service PDF (MARGE 4 mm, GOUTTIERE 1 mm)
        $marge = 4;
        $gouttiere = 1;
        $colonnes = max(1, (int) floor(($pageLargeur - 2 * $marge + $gouttiere) / ($largeur + $gouttiere)));
        $lignes = max(1, (int) floor(($pageHauteur - 2 * $marge + $gouttiere) / ($hauteur + $gouttiere)));

        $qr = (int) round(min($largeur, $hauteur) * 0.3);
        $qr = max(30, min(48, $qr));

        $affiche = static fn (float $v): string => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');

        return [
            'label' => 'Personnalisé ('.$affiche($largeur).'×'.$affiche($hauteur).')',
            'largeur' => $largeur,
            'hauteur' => $hauteur,
            'orientation' => $orientation,
            'page_orientation' => $orientation,
            'colonnes' => $colonnes,
            'lignes' => $lignes,
            'qr_defaut' => $qr,
        ];
    }

    // Commission effective du lot : spécifique (lot) > événement > organisateur > taux global du super admin (5 % au départ)
    public function commissionEffective(): float
    {
        if ($this->commission_pourcentage !== null && $this->commission_pourcentage !== '') {
            return (float) $this->commission_pourcentage;
        }

        return $this->evenement?->commissionEffective() ?? Setting::commissionParDefaut();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function evenement(): BelongsTo
    {
        return $this->belongsTo(Evenement::class);
    }

    public function tarif(): BelongsTo
    {
        return $this->belongsTo(Tarif::class)->withoutGlobalScope('visible');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'lot_physique_id');
    }

    // Codes d'un lot externe (événement hors plateforme)
    public function codesExternes(): HasMany
    {
        return $this->hasMany(CodeQrExterne::class, 'lot_physique_id');
    }

    // Lot géré dans « QR hors plateforme » : sans événement, ou pour un événement interne
    public function horsPlateforme(): bool
    {
        return $this->externe || (bool) $this->evenement?->interne;
    }

    // Titre de l'événement affiché (plateforme ou saisi librement)
    public function titreEvenement(): ?string
    {
        return $this->evenement?->titre ?? $this->nom_evenement;
    }

    // Tickets à imprimer : vrais tickets, ou codes externes présentés comme des tickets
    // non enregistrés (les services PDF ne lisent que id et code_unique).
    public function ticketsImprimables(): Collection
    {
        if (! $this->externe) {
            return $this->tickets()->where('annule', false)->orderBy('code_unique')->get();
        }

        return $this->codesExternes()->orderBy('id')->get()->map(function (CodeQrExterne $c) {
            $t = new Ticket;
            $t->forceFill(['id' => $c->id, 'code_unique' => $c->code]);

            return $t;
        });
    }

    public function ticketsAnnules(): HasMany
    {
        return $this->hasMany(Ticket::class, 'lot_physique_id')->where('annule', true);
    }

    public function getNombreAnnulesAttribute(): int
    {
        return $this->ticketsAnnules()->count();
    }

    public function getNombreRestantsAttribute(): int
    {
        return max(0, $this->quantite - $this->ticketsAnnules()->count());
    }

    public function getEstTransmisAttribute(): bool
    {
        return $this->statut === self::STATUT_TRANSMIS && $this->transmis_at !== null;
    }

    // Lot issu d'une demande au super admin : génération manuelle (template fourni par l'organisateur,
// QR positionné par le super admin). Les commandes « Générer mes QR codes » restent en auto_genere = true.
    public function estUneDemande(): bool
    {
        return ! $this->auto_genere;
    }

    // Le visuel du ticket a-t-il été fourni par l'organisateur ?
    public function templatePresent(): bool
    {
        return $this->template_path !== null && file_exists(storage_path("app/public/{$this->template_path}"));
    }

    public function statutLibelle(): string
    {
        return self::STATUTS[$this->statut]['label'] ?? ucfirst(str_replace('_', ' ', (string) $this->statut));
    }

    public function statutCouleur(): string
    {
        return self::STATUTS[$this->statut]['couleur'] ?? '#6c757d';
    }

    public function aUnTemplate(): bool
    {
        if ($this->template_path === null || $this->qr_x === null || $this->qr_y === null) {
            return false;
        }

        return file_exists(storage_path("app/public/{$this->template_path}"));
    }

    public function getTemplateUrlAttribute(): ?string
    {
        if (! $this->template_path) {
            return null;
        }

        return asset('storage/'.$this->template_path);
    }
}
