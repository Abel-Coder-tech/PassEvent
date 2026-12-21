<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingUtilisation extends Model
{
    protected $fillable = ['user_id', 'evenement_id', 'type', 'quantite', 'detail'];

    protected function casts(): array
    {
        return ['quantite' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function evenement(): BelongsTo
    {
        return $this->belongsTo(Evenement::class);
    }
}
