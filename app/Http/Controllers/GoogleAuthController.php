<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Factory as Socialite;

class GoogleAuthController extends Controller
{
    protected Socialite $socialite;

    public function __construct(Socialite $socialite)
    {
        $this->socialite = $socialite;
    }

    // Redirige vers Google pour l'espace affilié (même adresse de retour)
    public function redirectAffilie()
    {
        session(['google_cible' => 'affilie']);

        /** @var \Laravel\Socialite\Two\GoogleProvider $provider */
        $provider = $this->socialite->driver('google');

        return $provider->redirectUrl(url('/auth/google/callback'))->redirect();
    }

    // Redirige vers Google pour l'authentification OAuth
    public function redirect()
    {
        if (!config('services.google.client_id')) {
            return redirect()->route('inscriptions.organisateur')->withErrors(['email' => 'Authentification Google non configurée.']); // Config manquante
        }
        session()->forget('google_cible'); // Parcours organisateur
        // Callback sur le même hôte que la visite (www ou non), sinon la session/state est perdue
        /** @var \Laravel\Socialite\Two\GoogleProvider $provider */
        $provider = $this->socialite->driver('google');

        return $provider->redirectUrl(url('/auth/google/callback'))->redirect();
    }

    // Traite le callback Google après authentification
    public function callback()
    {
        try {
            $googleUser = $this->socialite->driver('google')->user();
        } catch (\Exception $e) {
            logger()->error('Google auth callback error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect()->route('login')->withErrors([
                'email' => 'Authentification Google annulée ou échouée. ' . (config('app.debug') ? $e->getMessage() : '')
            ]);
        }

        if (!$googleUser->getEmail()) {
            return redirect()->route('login')->withErrors(['email' => 'Impossible de récupérer votre email Google.']);
        }

        // Connexion / inscription lancée depuis l'espace affilié
        if (session()->pull('google_cible') === 'affilie') {
            return \App\Http\Controllers\Affiliate\AuthController::retourGoogle($googleUser->getEmail(), $googleUser->getName());
        }

        $existing = User::where('email', $googleUser->getEmail())->first();

        if ($existing) {
            // Connexion automatique si le compte existe déjà
            if (in_array($existing->statut, ['en_attente', 'incomplet', 'corrections_demandees', 'corrections_apportees', 'bloque'])) {
                Auth::login($existing); // Pas de remember cookie : session 30 min max
                request()->session()->regenerate();
                return redirect()->intended(route('dashboard'));
            }

            if ($existing->statut !== 'actif') {
                return redirect()->route('login')->withErrors([
                    'email' => 'Votre compte est ' . $existing->statut . ' (' . $googleUser->getEmail() . ').'
                ]);
            }

            Auth::login($existing); // Pas de remember cookie : session 30 min max
            request()->session()->regenerate();

            return $existing->role === 'super_admin'
                ? redirect()->intended(route('superadmin.dashboard'))
                : redirect()->intended(route('dashboard'));
        }

        // Nouveau compte : stocke les infos Google en session pour l'inscription
        $reg = session('registration', []);
        $reg['email'] = $googleUser->getEmail();
        $reg['email_verified'] = true;
        $reg['from_google'] = true;
        $reg['google_name'] = $googleUser->getName();
        $reg['google_avatar'] = $googleUser->getAvatar();
        $reg['step'] = 1;
        session(['registration' => $reg]);

        return redirect()->route('inscriptions.identity');
    }
}
