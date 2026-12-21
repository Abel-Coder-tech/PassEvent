<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingAchat extends Model
{
    public const STATUT_ATTENTE = 'en_attente_paiement';

    public const STATUT_PAYE = 'paye';

    protected $fillable = [
        'user_id', 'type', 'pack', 'quantite', 'montant', 'statut',
        'reference_paiement', 'fedapay_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:2',
            'quantite' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function estPaye(): bool
    {
        return $this->statut === self::STATUT_PAYE;
    }
}
