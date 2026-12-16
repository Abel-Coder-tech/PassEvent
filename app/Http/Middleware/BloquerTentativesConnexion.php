<?php

namespace App\Http\Middleware;

use App\Services\SecuriteService;
use App\Services\VerrouConnexionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protège tous les formulaires de connexion (organisateur, superadmin, équipe,
 * agents, affilié) contre le brute force et la rotation d'IP.
 *
 *  - 5 échecs sur un même COMPTE, quelle que soit l'IP -> verrou 15 min ;
 *  - 20 échecs depuis une même IP, tous comptes confondus -> verrou 15 min ;
 *  - 3 IP distinctes sur un même compte en 15 min -> verrou allongé 1 h + alerte ;
 *  - 2 verrous sur le même compte en 24 h -> verrou allongé 1 h (progressivité) ;
 *  - une connexion réussie remet à zéro les compteurs du compte.
 *
 * Le défi (question de calcul) sert de CAPTCHA maison : pas de service externe
 * et aucune donnée personnelle envoyée à un tiers.
 */
class BloquerTentativesConnexion
{
    public const MAX_PAR_COMPTE = 5;

    public const MAX_PAR_IP = 20;

    public const DUREE_SECONDES = 900; // 15 min

    public const DUREE_LONGUE = 3600; // 1 h

    public const FENETRE_ROTATION = 900; // 15 min

    public function __construct(private VerrouConnexionService $verrou) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Le défi ne doit jamais être bloqué par lui-même (boucle infinie).
        if ($request->routeIs('securite.defi')) {
            return $next($request);
        }

        $identifiant = $this->verrou->identifiant($request);
        $cleCompte = $this->verrou->cleCompte($request, $identifiant);
        $cleIp = $this->verrou->cleIp($request);
        $cleRotation = $this->verrou->cleRotation($cleCompte);
        $cleLong = $this->verrou->cleLong($cleCompte);

        $rotation = RateLimiter::tooManyAttempts($cleRotation, 1);
        $long = RateLimiter::tooManyAttempts($cleLong, 1);
        $compte = RateLimiter::tooManyAttempts($cleCompte, self::MAX_PAR_COMPTE);
        $ip = RateLimiter::tooManyAttempts($cleIp, self::MAX_PAR_IP);

        if ($rotation || $long || $compte || $ip) {
            $regle = match (true) {
                $rotation => 'rotation_ip',
                $long => 'rechidive',
                $compte => 'trop_d_essais_compte',
                default => 'trop_d_essais_ip',
            };

            // Compte de récidive : une seule fois par épisode de verrouillage.
            if ($compte && ! $rotation && ! $long) {
                $this->marquerRecidive($cleCompte);
            }

            app(SecuriteService::class)->enregistrer('connexion_bloquee', $request, [
                'identifiant' => $identifiant,
                'regle' => $regle,
            ]);

            $secondes = match (true) {
                $rotation => RateLimiter::availableIn($cleRotation),
                $long => RateLimiter::availableIn($cleLong),
                $compte => RateLimiter::availableIn($cleCompte),
                default => RateLimiter::availableIn($cleIp),
            };

            // CAPTCHA maison pour les formulaires web ; les API gardent un 429 JSON.
            if (! $request->expectsJson() && config('securite.defi_connexion', true)) {
                return $this->defi($request, $identifiant, $cleCompte, $secondes, $regle);
            }

            return $this->bloque($request, $secondes);
        }

        $reponse = $next($request);

        if ($this->estEchec($request, $reponse)) {
            RateLimiter::hit($cleCompte, self::DUREE_SECONDES);
            RateLimiter::hit($cleIp, self::DUREE_SECONDES);

            app(SecuriteService::class)->enregistrer('connexion_echouee', $request, [
                'identifiant' => $identifiant,
            ]);

            $this->detecterRotation($request, $identifiant, $cleCompte, $cleRotation);
        } elseif ($reponse->isSuccessful() || $reponse->isRedirection()) {
            RateLimiter::clear($cleCompte);
            $this->oublier($cleCompte);
        }

        return $reponse;
    }

    /**
     * Deux verrous sur le même compte en 24 h allongent le blocage à 1 h.
     */
    private function marquerRecidive(string $cleCompte): void
    {
        $arme = $this->verrou->cleCycleArme($cleCompte);
        if (! Cache::add($arme, true, self::DUREE_SECONDES)) {
            return;
        }

        $cycle = $this->verrou->cleCycle($cleCompte);
        Cache::add($cycle, 0, 86400);

        if ((int) Cache::increment($cycle) >= 2) {
            RateLimiter::hit($this->verrou->cleLong($cleCompte), self::DUREE_LONGUE);
        }
    }

    /**
     * Même compte, IP qui change : on relève les IP vues (hashées) sur 15 min.
     */
    private function detecterRotation(Request $request, ?string $identifiant, string $cleCompte, string $cleRotation): void
    {
        if ($identifiant === null || RateLimiter::tooManyAttempts($cleRotation, 1)) {
            return;
        }

        $cleIps = $this->verrou->cleIps($cleCompte);
        $ips = Cache::get($cleIps, []);
        $ip = hash('sha256', (string) $request->ip());

        if (! is_array($ips)) {
            $ips = [];
        }
        if (in_array($ip, $ips, true)) {
            return;
        }

        $ips[] = $ip;
        Cache::put($cleIps, $ips, self::FENETRE_ROTATION);

        $seuil = max(2, (int) config('securite.seuil_rotation_ip', 3));
        if (count($ips) >= $seuil) {
            RateLimiter::hit($cleRotation, self::DUREE_LONGUE);
            Cache::forget($cleIps);

            app(SecuriteService::class)->enregistrer('rotation_ip', $request, [
                'identifiant' => $identifiant,
                'regle' => 'rotation_ip',
                'ips' => count($ips),
            ]);
        }
    }

    private function oublier(string $cleCompte): void
    {
        RateLimiter::clear($this->verrou->cleRotation($cleCompte));
        RateLimiter::clear($this->verrou->cleLong($cleCompte));
        Cache::forget($this->verrou->cleIps($cleCompte));
        Cache::forget($this->verrou->cleCycle($cleCompte));
        Cache::forget($this->verrou->cleCycleArme($cleCompte));
    }

    /**
     * Un échec renvoie vers le formulaire de connexion (ou `/`), une réussite
     * vers un tableau de bord. On regarde la destination plutôt que le bac
     * d'erreurs de session : celui-ci peut contenir les erreurs "flashées" de
     * la tentative précédente et faire compter une bonne connexion comme un échec.
     */
    private function estEchec(Request $request, Response $reponse): bool
    {
        if (! $request->filled('mot_de_passe') && ! $request->filled('password')) {
            return false;
        }

        if ($request->expectsJson()) {
            return $reponse->getStatusCode() === 401;
        }

        if (! $reponse->isRedirection()) {
            return false;
        }

        $destination = (string) $reponse->headers->get('Location');
        $chemin = parse_url($destination, PHP_URL_PATH) ?: '/';
        $referer = parse_url((string) $request->headers->get('referer'), PHP_URL_PATH) ?: '';
        $formulaire = '/'.ltrim($request->path(), '/');

        return $chemin === $formulaire || $chemin === $referer || $chemin === '/';
    }

    /**
     * Affiche le défi (CAPTCHA maison). La réponse est stockée côté serveur,
     * dans la session : aucune questionVisible côté client n'est faisable à deviner
     * sans passer par le formulaire.
     */
    private function defi(Request $request, ?string $identifiant, string $cleCompte, int $secondes, string $regle): Response
    {
        $a = random_int(2, 9);
        $b = random_int(1, 8);

        $request->session()->put('securite.defi', [
            'cle' => $cleCompte,
            'question' => $a.' + '.$b.' = ?',
            'reponse' => $a + $b,
            'tentatives' => 0,
            'retour' => $request->headers->get('referer') ?: route('login'),
            'regle' => $regle,
            'identifiant' => $identifiant ? mb_substr($identifiant, 0, 255) : null,
        ]);

        return response()
            ->view('auth.defi-securite', [
                'question' => $a.' + '.$b.' = ?',
                'minutes' => max(1, (int) ceil($secondes / 60)),
                'erreur' => session('defiErreur'),
            ], 429)
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Retry-After' => (string) $secondes,
            ]);
    }

    private function bloque(Request $request, int $secondes): Response
    {
        $minutes = max(1, (int) ceil($secondes / 60));
        $message = "Trop de tentatives de connexion. Accès bloqué pendant {$minutes} minute(s), réessayez plus tard.";

        if ($request->expectsJson()) {
            return response()->json(['message' => 'too_many_attempts', 'detail' => $message], 429)
                ->header('Retry-After', (string) $secondes);
        }

        return back()->withErrors(['email' => $message])->onlyInput('email');
    }
}
