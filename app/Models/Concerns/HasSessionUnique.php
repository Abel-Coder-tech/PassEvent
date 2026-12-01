<?php

namespace App\Models\Concerns;

use Illuminate\Support\Carbon;

/**
 * Session unique par compte : une clé aléatoire est enregistrée à la
 * connexion et effacée à la déconnexion. Tant que la clé est active, toute
 * autre connexion avec le même identifiant est refusée.
 *
 * La réservation suit l'activité : chaque requête de l'appareil connecté la
 * prolonge, et l'appli envoie un signal de présence toutes les minutes tant
 * qu'elle est ouverte. Un appareil qui disparaît sans se déconnecter
 * (téléphone éteint, batterie vide, réseau perdu, appli fermée de force)
 * libère donc le compte au bout de RESERVATION_MINUTES : l'agent peut se
 * reconnecter sur un autre téléphone presque tout de suite. Un appareil
 * toujours actif garde sa place : un autre est refusé.
 */
trait HasSessionUnique
{
    public const RESERVATION_MINUTES = 3;

    /**
     * Appelé à chaque requête authentifiée : vrai si [$cle] est bien la
     * session de ce compte. Prolonge la réservation ; une réservation expirée
     * mais jamais reprise par un autre appareil est simplement renouvelée.
     */
    public function garderSession(?string $cle): bool
    {
        if ($cle === null || ! hash_equals((string) $this->session_cle, $cle)) {
            return false;
        }

        // Écriture au plus une fois par minute (signal de présence de l'appli).
        $seuil = now()->addMinutes(self::RESERVATION_MINUTES - 1);
        if (empty($this->session_expire_le) || Carbon::parse($this->session_expire_le)->lt($seuil)) {
            $this->forceFill(['session_expire_le' => now()->addMinutes(self::RESERVATION_MINUTES)])->save();
        }

        return true;
    }

    public function sessionEstActive(): bool
    {
        if (empty($this->session_cle)) {
            return false;
        }

        return empty($this->session_expire_le)
            || Carbon::parse($this->session_expire_le)->isFuture();
    }

    public function ouvrirSession(string $cle): void
    {
        $expireLe = now()->addMinutes(self::RESERVATION_MINUTES);

        $this->forceFill([
            'session_cle' => $cle,
            'session_expire_le' => $expireLe,
        ])->save();
    }

    /**
     * Réserve la session en une seule requête : deux connexions simultanées
     * ne peuvent pas toutes deux réussir. Retourne false si une session est
     * déjà active pour ce compte.
     */
    public function reserverSession(string $cle): bool
    {
        $expireLe = now()->addMinutes(self::RESERVATION_MINUTES);

        $reserve = $this->newQuery()
            ->whereKey($this->getKey())
            ->where(function ($query) {
                $query->whereNull('session_cle')
                    ->orWhereNull('session_expire_le')
                    ->orWhere('session_expire_le', '<=', now());
            })
            ->update([
                'session_cle' => $cle,
                'session_expire_le' => $expireLe,
            ]);

        if ($reserve) {
            $this->forceFill([
                'session_cle' => $cle,
                'session_expire_le' => $expireLe,
            ]);
        }

        return (bool) $reserve;
    }

    // Sans clé fournie, la session est fermée quoi qu'il arrive (logout global,
    // changement de mot de passe). Avec une clé, seul le bon appareil peut la fermer.
    public function fermerSession(?string $cle = null): void
    {
        if ($cle !== null && ! hash_equals((string) $this->session_cle, $cle)) {
            return;
        }

        $this->forceFill([
            'session_cle' => null,
            'session_expire_le' => null,
        ])->save();
    }
}
