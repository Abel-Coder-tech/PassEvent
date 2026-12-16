<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SecuriteService;
use App\Services\VerrouConnexionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Défi anti-robot (CAPTCHA maison) présenté après un blocage de connexion.
 * La question et sa réponse ne vivent que dans la session du visiteur.
 */
class DefiSecuriteController extends Controller
{
    public function verifier(Request $request)
    {
        $donnees = $request->validate([
            'reponse' => ['required', 'string', 'max:10'],
        ], [
            'reponse.required' => 'Veuillez répondre à la question.',
        ]);

        $defi = $request->session()->get('securite.defi');
        if (! is_array($defi) || ! isset($defi['cle'], $defi['reponse'])) {
            return redirect(route('login'));
        }

        $reponse = trim($donnees['reponse']);
        $retour = is_string($defi['retour'] ?? null) ? $defi['retour'] : route('login');

        if (! ctype_digit($reponse) || (int) $reponse !== (int) $defi['reponse']) {
            $defi['tentatives'] = ((int) ($defi['tentatives'] ?? 0)) + 1;

            if ($defi['tentatives'] >= 5) {
                $request->session()->forget('securite.defi');
                app(SecuriteService::class)->enregistrer('defi_echoue', $request, [
                    'regle' => 'defi_trop_echecs',
                    'identifiant' => $defi['identifiant'] ?? null,
                ]);

                return redirect($retour)->with('error', 'Trop de mauvaises réponses. Réessayez dans quelques minutes.');
            }

            $a = random_int(2, 9);
            $b = random_int(1, 8);
            $defi['question'] = $a.' + '.$b.' = ?';
            $defi['reponse'] = $a + $b;
            $request->session()->put('securite.defi', $defi);

            return back()->with('defiErreur', 'Réponse incorrecte. Voici une nouvelle question.');
        }

        // Défi réussi : on libère ce compte (mais pas l'IP, qui reste limitée).
        $cle = (string) $defi['cle'];
        $verrou = app(VerrouConnexionService::class);

        RateLimiter::clear($cle);
        RateLimiter::clear($verrou->cleRotation($cle));
        RateLimiter::clear($verrou->cleLong($cle));
        Cache::forget($verrou->cleIps($cle));
        Cache::forget($verrou->cleCycle($cle));
        Cache::forget($verrou->cleCycleArme($cle));

        $request->session()->forget('securite.defi');

        app(SecuriteService::class)->enregistrer('defi_reussi', $request, [
            'regle' => 'defi',
            'identifiant' => $defi['identifiant'] ?? null,
        ]);

        return redirect($retour)->with('success', 'Vérification réussie. Vous pouvez vous connecter.');
    }
}
