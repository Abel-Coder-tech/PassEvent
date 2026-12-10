<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'superadmin' => \App\Http\Middleware\CheckSuperAdmin::class,
            'equipe_permission' => \App\Http\Middleware\CheckPermissionEquipe::class,
            'agent' => \App\Http\Middleware\CheckAgent::class,
            'agent_vente' => \App\Http\Middleware\CheckAgentVente::class,
            'affiliate' => \App\Http\Middleware\CheckAffiliate::class,
            'profil_verifie' => \App\Http\Middleware\CheckProfilActif::class,
            'compte_actif' => \App\Http\Middleware\CheckCompteActif::class,
            'compte_incomplet' => \App\Http\Middleware\RestreindreCompteIncomplet::class,
            'connexion.verrou' => \App\Http\Middleware\BloquerTentativesConnexion::class,
            'gestion.org' => \App\Http\Middleware\GestionOrganisateurMiddleware::class,
            'no_cache' => \App\Http\Middleware\NoCache::class,
            'agent.api' => \App\Http\Middleware\EnsureAgentIsActive::class,
            'agent.vente.api' => \App\Http\Middleware\EnsureAgentVenteIsActive::class,
            'agent.evenement.ouvert' => \App\Http\Middleware\EvenementAgentEnCours::class,
            'abilities' => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
            'ability' => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
        ]);

        // Canonicalisation de l'hôte : www.paxevent.com → paxevent.com (301),
        // avec re-signature des URL signées envoyées par email.
        $middleware->append(\App\Http\Middleware\CanonicaliserHote::class);

        // En-têtes de sécurité sur toutes les réponses
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Journal de sécurité : IP bloquées, robots d'attaque, liens suspects, attaques
        $middleware->append(\App\Http\Middleware\DetecterAttaques::class);

        // En-têtes X-Forwarded-* (IP du visiteur, HTTPS) : proxy local de l'hébergeur
        // + plages officielles Cloudflare (à rafraîchir depuis https://www.cloudflare.com/ips-v4
        // et https://www.cloudflare.com/ips-v6 lors de la mise en place du CDN).
        // Une requête venue directement d'Internet ne peut pas inventer son IP avec un
        // faux X-Forwarded-For : seules ces sources sont autorisées à le faire.
        $middleware->trustProxies(at: [
            '127.0.0.1', '::1',
            '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16',
            'fc00::/7',

            // Cloudflare IPv4
            '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22',
            '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
            '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22',
            '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
            '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',

            // Cloudflare IPv6
            '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32',
            '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29',
            '2c0f:f248::/32',
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\CheckInactivite::class, // Deconnexion aphe 30 min d'inactivite
            \App\Http\Middleware\DefinirLangue::class, // Français / anglais sur les pages publiques
        ]);

        $middleware->validateCsrfTokens(except: [
            'paiement/webhook',
            'consentement',
        ]);

        // Le cookie de langue n'a rien de secret : lisible sans chiffrement
        $middleware->encryptCookies(except: ['pax_langue']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Session expirée / token CSRF invalide (419) : on redirige au lieu de
        // laisser la page morte. Attention : Laravel convertit TokenMismatchException
        // en HttpException(419) dans prepareException AVANT de consulter les
        // callbacks de rendu, donc on matche HttpException, pas TokenMismatchException.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null; // laisser les autres erreurs HTTP suivre leur cours
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Votre session a expiré. Veuillez rafraîchir la page.'], 419);
            }

            // L'utilisateur reviendra sur la page d'ou il venait apres sa
            // reconnexion (sauf si le formulaire arrivait d'une page de login).
            $retour = $request->headers->get('referer');
            $chemin = $retour ? parse_url($retour, PHP_URL_PATH) : null;
            if ($retour && $chemin && ! in_array($chemin, ['/login', '/superadmin/login', '/connexion'], true)) {
                $request->session()->put('url.intended', $retour);
            }

            return redirect()->back()->with('error', 'Votre session a expiré. Le formulaire a été rechargé, veuillez réessayer.');
        });
    })->create();
