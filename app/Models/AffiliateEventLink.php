<?php

namespace App\Models;

use App\Services\AffiliationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Mecanisme B : lien de co-parrainage d'un affilie sur un evenement ouvert.
class AffiliateEventLink extends Model
{
    protected $fillable = [
        'evenement_id',
        'affiliate_id',
        'code',
        'pourcentage',
        'actif',
        'clics',
    ];

    protected function casts(): array
    {
        return [
            'pourcentage' => 'decimal:2',
            'actif' => 'boolean',
            'clics' => 'integer',
        ];
    }

    // Un lien fonctionne si l'affilié l'a gardé actif ET si l'organisateur n'a
    // pas désactivé le co-parrainage (voir Evenement::liensAffiliationOuverts()).
    public function estUtilisable(): bool
    {
        return $this->actif && (bool) $this->evenement?->liensAffiliationOuverts();
    }

    public function scopeUtilisables(Builder $query): Builder
    {
        return $query->where('actif', true)
            ->whereHas('evenement', fn ($q) => $q->where(fn ($q) => $q
                ->where('co_parrainage_actif', true)
                ->orWhere('liens_affiliation_maintenus', true)));
    }

    // Cashback de l'acheteur (points de %), calculé sur le taux de CE lien
    // avec la part de cashback propre à l'événement.
    public function cashbackPourcentage(): float
    {
        return AffiliationService::tauxCashback((float) $this->pourcentage, (float) $this->evenement?->partCashback());
    }

    public function evenement(): BelongsTo
    {
        return $this->belongsTo(Evenement::class);
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class);
    }
}
