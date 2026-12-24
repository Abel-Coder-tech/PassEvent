<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\AgentVente;
use Illuminate\Database\Eloquent\Model;

/**
 * Un email d'agent (scan ou vente) n'est réservé que tant que l'événement
 * de l'agent n'est pas passé. Une fois l'événement passé, l'email est libéré :
 * l'organisateur voit toujours l'ancien agent, mais l'email peut servir à un
 * nouvel agent, et seul ce nouveau compte peut alors se connecter.
 */
class EmailAgent
{
    /** Un agent de scan d'un événement non passé utilise-t-il déjà cet email ? */
    public static function occupeScan(string $email, ?int $ignorerId = null): bool
    {
        return self::occupe(Agent::class, $email, $ignorerId);
    }

    /** Un agent de vente d'un événement non passé utilise-t-il déjà cet email ? */
    public static function occupeVente(string $email, ?int $ignorerId = null): bool
    {
        return self::occupe(AgentVente::class, $email, $ignorerId);
    }

    /**
     * Compte à utiliser pour la connexion : celui dont l'événement n'est pas
     * passé, sinon le plus récent (qui recevra le refus « événement terminé »).
     *
     * @template T of Model
     *
     * @param  class-string<T>  $classe
     * @return T|null
     */
    public static function pourConnexion(string $classe, string $email): ?Model
    {
        $agents = $classe::with('evenement')->where('email', $email)->orderByDesc('id')->get();

        return $agents->first(fn ($a) => self::enCours($a)) ?? $agents->first();
    }

    private static function occupe(string $classe, string $email, ?int $ignorerId): bool
    {
        return $classe::with('evenement')
            ->where('email', $email)
            ->when($ignorerId, fn ($q) => $q->where('id', '!=', $ignorerId))
            ->get()
            ->contains(fn ($a) => self::enCours($a));
    }

    // L'email reste réservé tant que l'événement de l'agent n'est pas passé
    private static function enCours(Model $agent): bool
    {
        return ! $agent->evenement || ! $agent->evenement->evenementPasse();
    }
}
