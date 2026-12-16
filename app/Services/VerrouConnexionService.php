<?php

namespace App\Services;

use Illuminate\Http\Request;

/**
 * Clés de verrouillage des formulaires de connexion.
 *
 * Point important : la clé « compte » ne contient JAMAIS l'IP. Sans cela, un
 * attaquant qui change d'IP (VPN, proxy, botnet ou faux X-Forwarded-For)
 * obtient une nouvelle clé et repart avec un compteur vierge. Le compte est
 * donc identifié par son espace (organisateur, agent, superadmin…) + son
 * identifiant, uniquement.
 */
class VerrouConnexionService
{
    // Tous les noms de champs utilisés par les formulaires de connexion
    public const CHAMPS_IDENTITE = ['email', 'pseudo', 'telephone', 'login', 'identifiant'];

    // Identifiant tenté, quel que soit le formulaire
    public function identifiant(Request $request): ?string
    {
        foreach (self::CHAMPS_IDENTITE as $champ) {
            if ($request->filled($champ) && is_string($request->input($champ))) {
                return trim($request->input($champ));
            }
        }

        return null;
    }

    // Espace de connexion : évite qu'un même email dans deux espaces partage un verrou
    public function espace(Request $request): string
    {
        return match (true) {
            $request->is('superadmin', 'superadmin/*') => 'superadmin',
            $request->is('equipe', 'equipe/*') => 'equipe',
            $request->is('agent-vente', 'agent-vente/*', 'api/agent-vente/*') => 'agent_vente',
            $request->is('agent', 'agent/*', 'api/agent/*') => 'agent_scan',
            $request->is('affiliation', 'affiliation/*', 'affilie', 'affilie/*') => 'affilie',
            default => 'organisateur',
        };
    }

    // Verrou principal : PAR COMPTE, sans IP
    public function cleCompte(Request $request, ?string $identifiant = null): string
    {
        $identifiant = strtolower(trim((string) ($identifiant ?? $this->identifiant($request))));

        return 'connexion-verrou-compte:'.$this->espace($request).':'.hash('sha256', $identifiant);
    }

    public function cleIp(Request $request): string
    {
        return 'connexion-verrou-ip:'.(string) $request->ip();
    }

    // Verrou allongé après rotation d'IP ou récidive
    public function cleRotation(string $cleCompte): string
    {
        return 'connexion-rotation:'.$cleCompte;
    }

    public function cleLong(string $cleCompte): string
    {
        return 'connexion-lock-long:'.$cleCompte;
    }

    // IPs vues récemment pour ce compte (rotation)
    public function cleIps(string $cleCompte): string
    {
        return 'connexion-ips:'.$cleCompte;
    }

    public function cleCycle(string $cleCompte): string
    {
        return 'connexion-cycle:'.$cleCompte;
    }

    public function cleCycleArme(string $cleCompte): string
    {
        return 'connexion-cycle-armed:'.$cleCompte;
    }
}
