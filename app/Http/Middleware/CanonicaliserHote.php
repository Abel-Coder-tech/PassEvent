<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Redirige l'hôte `www` vers le domaine nu, qui est l'hôte canonique utilisé
 * par les liens envoyés par email (sitemap, billets, paiement, retrait).
 *
 * Les URL signées sont re-signées sur l'hôte canonique : la signature Laravel
 * inclut le schéma et l'hôte, une simple redirection 301 les rendrait invalides.
 * Les liens d'affiliation /r/{code} sont laissés au contrôleur pour qu'il
 * enregistre la session avant de rediriger vers l'événement.
 */
class CanonicaliserHote
{
    private const HOTE_CANONIQUE = 'paxevent.com';
    private const SCHEMA = 'https';
    private const HOTES_A_REDIRIGER = ['www.paxevent.com'];

    public function handle(Request $request, Closure $next)
    {
        $hote = strtolower($request->getHost());

        if ($hote === self::HOTE_CANONIQUE) {
            return $next($request);
        }

        // Ne pas casser les POST (webhook, formulaires) : une 301 peut transformer
        // la requête en GET et perdre le corps.
        if (! $request->isMethodSafe()) {
            return $next($request);
        }

        // Le contrôleur doit voir la requête pour capturer l'affiliation en session.
        if ($request->is('r/*')) {
            return $next($request);
        }

        if (! in_array($hote, self::HOTES_A_REDIRIGER, true)) {
            return $next($request); // Hôte inconnu : on ne touche pas.
        }

        $chemin = rtrim(self::SCHEMA.'://'.self::HOTE_CANONIQUE.$request->getPathInfo(), '/');
        $queryBrute = (string) $request->server('QUERY_STRING');

        $parametres = [];
        if ($queryBrute !== '') {
            parse_str($queryBrute, $parametres);
        }

        $signe = array_key_exists('signature', $parametres);
        unset($parametres['signature']);

        $query = $parametres === []
            ? ''
            : http_build_query($parametres, '', '&', PHP_QUERY_RFC3986);

        $cible = $query === '' ? $chemin : $chemin.'?'.$query;

        if ($signe) {
            // Laravel signe avec la valeur brute de config('app.key') (préfixe
            // "base64:" inclus), pas avec la clé décodée de l'encrypteur.
            $cle = config('app.key');
            if (is_array($cle)) {
                $cle = $cle[0] ?? null;
            }
            if (! is_string($cle) || $cle === '') {
                throw new BadRequestHttpException('Clé de signature indisponible.');
            }
            $signature = hash_hmac('sha256', $cible, $cle);
            $cible .= ($query === '' ? '?' : '&').'signature='.rawurlencode($signature);
        }

        return redirect()->to($cible, 301);
    }
}
