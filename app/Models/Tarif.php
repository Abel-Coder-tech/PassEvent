<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tarif extends Model
{
    use HasFactory;

    protected $fillable = [
        'evenement_id',
        'evenement_date_id',
        'nom',
        'prix',
        'quantite_disponible',
        'quantite_vendue',
        'statut',
    ];

    public const STATUT_MASQUE = 'désactivé';

    // Un tarif « supprimé » après des ventes est seulement masqué : il
    // disparaît de partout (vente, listes, compteurs) mais reste lié aux
    // billets déjà émis. Pour le relire : Tarif::withoutGlobalScope('visible').
    protected static function booted(): void
    {
        static::addGlobalScope('visible', function (Builder $q) {
            $q->where($q->getModel()->getTable().'.statut', '!=', self::STATUT_MASQUE);
        });
    }

    public function aDesVentes(): bool
    {
        return (int) $this->quantite_vendue > 0 || $this->tickets()->exists();
    }

    // Suppression demandée par l'organisateur : masqué s'il a déjà vendu,
    // supprimé définitivement sinon.
    public function supprimerOuMasquer(): void
    {
        if ($this->aDesVentes()) {
            $this->update(['statut' => self::STATUT_MASQUE]);
        } else {
            $this->delete();
        }
    }

    public function getLabel(): string
    {
        return $this->nom;
    }

    public function evenement(): BelongsTo
    {
        return $this->belongsTo(Evenement::class);
    }

    // Jour auquel ce tarif est rattaché. `null` = valable toutes les dates
    // de l'événement (packs et tarifs historiques).
    public function jour(): BelongsTo
    {
        return $this->belongsTo(EvenementDate::class, 'evenement_date_id');
    }

    // Places réellement occupées sur ce tarif : billets en ligne et billets
    // physiques de la plateforme, y compris les réservations non expirées.
    public function placesOccupees(): int
    {
        return (int) $this->tickets()->actifsPourCapacite()->sum('quantite');
    }

    // Stock encore vendable sur le tarif (illimité si null).
    public function stockRestant(): int
    {
        if ($this->quantite_disponible === null) {
            return PHP_INT_MAX;
        }

        return max(0, (int) $this->quantite_disponible - $this->placesOccupees());
    }

    // Le stock propre du tarif (illimité si null) permet-il `$quantite` ventes de plus ?
    public function aStockPour(int $quantite): bool
    {
        return $this->quantite_disponible === null
            || $this->placesOccupees() + $quantite <= (int) $this->quantite_disponible;
    }

    public function estPack(): bool
    {
        return $this->evenement_date_id === null;
    }

    // Billet à la journée : vendable jusqu'à la fin de vente de son jour.
    // Pack simple : vendable jusqu'à la fin de vente du premier jour payant
    // (un premier jour gratuit ne ferme donc pas la vente des packs).
    // Pack VIP : vendable jusqu'au dernier jour, car il n'existe pas de billet
    // VIP à la journée pour le remplacer.
    public function estEncoreVendable(): bool
    {
        if ($this->evenement_date_id !== null) {
            $jour = $this->relationLoaded('jour') ? $this->jour : $this->jour()->first();

            return $jour !== null && ! $jour->estTermine();
        }

        $fin = Evenement::estPackVip($this)
            ? $this->evenement?->finVente()
            : $this->evenement?->finVentePacks();

        return $fin === null || now()->lte($fin);
    }

    public function codesPromos(): HasMany
    {
        return $this->hasMany(CodePromo::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function lotsPhysiques(): HasMany
    {
        return $this->hasMany(LotPhysique::class);
    }

    public function demandesModification(): HasMany
    {
        return $this->hasMany(DemandeModificationTarif::class, 'tarif_id');
    }
}