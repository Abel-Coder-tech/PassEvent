<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Langue des pages publiques (français par défaut, anglais au choix).
 *
 * Le choix du visiteur (drapeaux du pied de page) est gardé dans un cookie.
 * Sans choix, le site est en français. Les espaces
 * organisateur, agents et super admin restent toujours en français.
 */
class DefinirLangue
{
    public const LANGUES = ['fr', 'en'];

    public const COOKIE = 'pax_langue';

    /** Routes publiques traduites (noms ou préfixes terminés par « . »). */
    private const ROUTES_PUBLIQUES = [
        'accueil', 'evenements.public', 'evenements.public.', 'evenements.achat', 'evenements.me-prevenir',
        'evenements.liste-attente', 'evenements.contacter-organisateur', 'paiement.', 'confirmation.',
        'tickets.recuperer', 'tickets.rechercher', 'tickets.telecharger', 'tickets.telecharger-tous',
        'aide', 'contact', 'contact.', 'confidentialite', 'cgu', 'cgv', 'mentions-legales',
        'politique-remboursement', 'affiliation', 'newsletter.', 'langue.changer',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $langue = self::estPublique($request) ? self::langueDuVisiteur($request) : 'fr';

        app()->setLocale($langue);
        Carbon::setLocale($langue);

        return $next($request);
    }

    public static function langueDuVisiteur(Request $request): string
    {
        $choix = $request->cookie(self::COOKIE);
        if (in_array($choix, self::LANGUES, true)) {
            return $choix;
        }

        // Pas de choix : français (les robots de Google indexent la version française)
        return 'fr';
    }

    private static function estPublique(Request $request): bool
    {
        $nom = $request->route()?->getName();
        if (! $nom) {
            return false;
        }
        foreach (self::ROUTES_PUBLIQUES as $route) {
            if ($nom === $route || (str_ends_with($route, '.') && str_starts_with($nom, $route))) {
                return true;
            }
        }

        return false;
    }
}
