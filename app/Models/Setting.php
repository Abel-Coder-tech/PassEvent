<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, $default = null)
    {
        return Cache::remember("setting.{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        });
    }

    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("setting.{$key}");
    }

    // Taux de commission PaxEvent appliqué quand ni l'événement ni
    // l'organisateur n'ont de taux propre. Réglable par le super admin.
    public const COMMISSION_DEFAUT_INITIALE = 10.0;

    public static function commissionParDefaut(): float
    {
        // Table des réglages indisponible (migration, base de test réduite) : taux initial
        return rescue(
            fn () => static::getFloat('commission_defaut', self::COMMISSION_DEFAUT_INITIALE),
            self::COMMISSION_DEFAUT_INITIALE,
            false,
        );
    }

    public static function getFloat(string $key, float $default = 0): float
    {
        $value = static::get($key, $default);
        return is_numeric($value) ? (float) $value : $default;
    }
}
