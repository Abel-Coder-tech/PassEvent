<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Mail\AffiliatePasswordResetOtp;
use App\Models\Affiliate;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class AuthController extends Controller
{
    // Formulaire de connexion de l'espace affilie
    public function showLoginForm()
    {
        return view('affiliate.auth.login');
    }

    public function showForgotPasswordForm()
    {
        return view('affiliate.auth.forgot-password');
    }

    public function showResetPasswordForm(Request $request)
    {
        $email = $request->session()->get('affiliate_password_reset_email');
        $verifiedAt = $request->session()->get('affiliate_password_reset_verified_at');
        $affiliate = is_string($email)
            ? Affiliate::whereRaw('LOWER(email) = ?', [$email])->first()
            : null;

        if (
            ! $affiliate
            || ! is_numeric($verifiedAt)
            || (int) $verifiedAt <= now()->subMinutes(10)->timestamp
            || ! $affiliate->password_reset_code
            || ! $affiliate->password_reset_expires_at
            || $affiliate->password_reset_expires_at->isPast()
        ) {
            $request->session()->forget('affiliate_password_reset_verified_at');

            return redirect()->route('affiliate.password.request')
                ->withErrors(['code' => 'Veuillez vérifier un code valide avant de choisir un nouveau mot de passe.']);
        }

        return view('affiliate.auth.reset-password');
    }

    public function sendPasswordResetCode(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:150',
        ], [
            'email.required' => 'Veuillez saisir votre adresse email.',
            'email.email' => 'Veuillez saisir une adresse email valide.',
        ]);

        $email = Str::lower($validated['email']);
        $affiliate = Affiliate::whereRaw('LOWER(email) = ?', [$email])->first();

        if ($affiliate) {
            $sentAt = $request->session()->get('affiliate_password_reset_sent_at');
            if (
                $request->session()->get('affiliate_password_reset_email') === $email
                && is_numeric($sentAt)
                && (int) $sentAt > now()->subMinutes(10)->timestamp
            ) {
                return back()->withErrors([
                    'email' => 'Vous pourrez demander un nouveau code après la fin du compte à rebours.',
                ]);
            }

            $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $affiliate->forceFill([
                'password_reset_code' => Hash::make($code),
                'password_reset_expires_at' => now()->addMinutes(10),
            ])->save();

            Mail::to($affiliate->email)->send(new AffiliatePasswordResetOtp($code));

            $request->session()->put([
                'affiliate_password_reset_email' => $email,
                'affiliate_password_reset_sent_at' => now()->timestamp,
            ]);
            $request->session()->forget('affiliate_password_reset_verified_at');

            return back()->with('success', 'Un code de réinitialisation vient de vous être envoyé.');
        }

        $request->session()->forget([
            'affiliate_password_reset_email',
            'affiliate_password_reset_sent_at',
            'affiliate_password_reset_verified_at',
        ]);

        return back()->with('success', 'Si un compte est associé à cet email, un code de réinitialisation vient de vous être envoyé.');
    }

    public function verifyPasswordResetCode(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|digits:4',
        ], [
            'code.required' => 'Veuillez saisir le code reçu par email.',
            'code.digits' => 'Le code doit contenir 4 chiffres.',
        ]);

        $email = $request->session()->get('affiliate_password_reset_email');
        if (! is_string($email)) {
            return redirect()->route('affiliate.password.request')
                ->withErrors(['email' => 'Veuillez d’abord demander un code de réinitialisation.']);
        }

        $affiliate = Affiliate::whereRaw('LOWER(email) = ?', [$email])->first();
        if (
            ! $affiliate
            || ! $affiliate->password_reset_code
            || ! $affiliate->password_reset_expires_at
            || $affiliate->password_reset_expires_at->isPast()
            || ! Hash::check($validated['code'], $affiliate->password_reset_code)
        ) {
            return back()->withErrors([
                'code' => 'Ce code est invalide ou expiré. Demandez un nouveau code.',
            ]);
        }

        $request->session()->put('affiliate_password_reset_verified_at', now()->timestamp);

        return redirect()->route('affiliate.password.reset-form');
    }

    public function resetPassword(Request $request)
    {
        $email = $request->session()->get('affiliate_password_reset_email');
        $verifiedAt = $request->session()->get('affiliate_password_reset_verified_at');
        $affiliate = is_string($email)
            ? Affiliate::whereRaw('LOWER(email) = ?', [$email])->first()
            : null;

        if (
            ! $affiliate
            || ! is_numeric($verifiedAt)
            || (int) $verifiedAt <= now()->subMinutes(10)->timestamp
            || ! $affiliate->password_reset_code
            || ! $affiliate->password_reset_expires_at
            || $affiliate->password_reset_expires_at->isPast()
        ) {
            $request->session()->forget('affiliate_password_reset_verified_at');

            return redirect()->route('affiliate.password.request')
                ->withErrors(['code' => 'Veuillez vérifier un code valide avant de choisir un nouveau mot de passe.']);
        }

        $validated = $request->validate([
            'password' => 'required|string|min:8|max:255|confirmed',
        ], [
            'password.required' => 'Veuillez saisir un nouveau mot de passe.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $affiliate->forceFill([
            'password' => Hash::make($validated['password']),
            'password_reset_code' => null,
            'password_reset_expires_at' => null,
        ])->save();

        $request->session()->forget('affiliate_password_reset_email');
        $request->session()->forget('affiliate_password_reset_sent_at');
        $request->session()->forget('affiliate_password_reset_verified_at');

        return redirect()->route('affiliate.login')
            ->with('success', 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.');
    }

    // Authentifie un affilie
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'L\'email est obligatoire.',
            'password.required' => 'Le mot de passe est obligatoire.',
        ]);

        $affiliate = Affiliate::where('email', $request->email)->first();

        if (!$affiliate || !Hash::check($request->password, $affiliate->password)) {
            return back()->withErrors(['email' => 'Ces identifiants ne correspondent pas.'])->onlyInput('email');
        }

        if (!$affiliate->actif) {
            return back()->withErrors(['email' => 'Votre compte a été désactivé. Contactez le support.'])->onlyInput('email');
        }

        Auth::guard('affiliate')->login($affiliate, $request->boolean('remember'));
        $affiliate->update(['dernier_acces' => now()]);

        return redirect()->intended(route('affiliate.dashboard'));
    }

    // ---------- Inscription (comme les organisateurs) ----------
    // 1. Email (code à 4 chiffres) ou Google  2. Identité et mot de passe

    private function inscription(): array
    {
        return session('affiliate_registration', []);
    }

    // Un email ne peut servir qu'à un seul compte : affilié OU organisateur.
    private function emailDejaPris(string $email): ?string
    {
        if (Affiliate::whereRaw('LOWER(email) = ?', [Str::lower($email)])->exists()) {
            return 'Un compte affilié existe déjà avec cet email. Connectez-vous.';
        }
        if (User::whereRaw('LOWER(email) = ?', [Str::lower($email)])->exists()) {
            return 'Cet email est déjà utilisé par un compte organisateur.';
        }

        return null;
    }

    // Étape 1 : Google ou adresse email
    public function showRegisterForm()
    {
        return view('affiliate.auth.register');
    }

    // Envoie le code de vérification par email
    public function sendRegisterCode(Request $request, OtpService $otp)
    {
        $request->validate(['email' => 'required|email:filter|max:150'], [
            'email.required' => 'Veuillez saisir votre adresse email.',
            'email.email' => 'Veuillez saisir une adresse email valide, sans accent ni espace.',
        ]);
        $email = Str::lower(trim($request->email));

        if ($erreur = $this->emailDejaPris($email)) {
            return back()->withErrors(['email' => $erreur])->withInput();
        }

        try {
            $otp->generateAndSend($email);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['email' => "Échec d'envoi du code de vérification."])->withInput();
        }

        session(['affiliate_registration' => [
            'email' => $email,
            'email_verified' => false,
            'otp_sent_at' => now()->timestamp,
        ]]);

        return redirect()->route('affiliate.register.verify');
    }

    public function showRegisterVerify()
    {
        $reg = $this->inscription();
        if (empty($reg['email'])) {
            return redirect()->route('affiliate.register');
        }

        return view('affiliate.auth.verify', [
            'email' => $reg['email'],
            'otpSentAt' => $reg['otp_sent_at'] ?? now()->timestamp,
        ]);
    }

    public function verifyRegisterCode(Request $request, OtpService $otp)
    {
        $reg = $this->inscription();
        if (empty($reg['email'])) {
            return redirect()->route('affiliate.register');
        }

        $request->validate(['code' => 'required|string|size:4']);

        $resultat = $otp->verify($reg['email'], $request->code);
        if ($resultat === 'invalide') {
            return back()->withErrors(['code' => 'Code invalide. Vérifiez votre email ou demandez un nouveau code.']);
        }
        if ($resultat === 'expire') {
            return back()->withErrors(['code' => 'Ce code a expiré. Cliquez sur Renvoyer le code pour en recevoir un nouveau.']);
        }

        $reg['email_verified'] = true;
        session(['affiliate_registration' => $reg]);

        return redirect()->route('affiliate.register.identity');
    }

    public function resendRegisterCode(Request $request, OtpService $otp)
    {
        $reg = $this->inscription();
        if (empty($reg['email'])) {
            return response()->json(['success' => false]);
        }

        try {
            $otp->generateAndSend($reg['email']);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['success' => false, 'message' => "Échec d'envoi du code de vérification."]);
        }

        $reg['otp_sent_at'] = now()->timestamp;
        session(['affiliate_registration' => $reg]);

        return response()->json(['success' => true]);
    }

    // Étape 2 : identité (et mot de passe, sauf inscription Google)
    public function showIdentity()
    {
        $reg = $this->inscription();
        if (empty($reg['email']) || empty($reg['email_verified'])) {
            return redirect()->route('affiliate.register');
        }

        return view('affiliate.auth.identity', [
            'fromGoogle' => ! empty($reg['from_google']),
            'nomGoogle' => $reg['google_name'] ?? '',
            'email' => $reg['email'],
        ]);
    }

    // Crée le compte affilié (compte distinct des comptes organisateurs)
    public function register(Request $request)
    {
        $reg = $this->inscription();
        if (empty($reg['email']) || empty($reg['email_verified'])) {
            return redirect()->route('affiliate.register');
        }
        // from_google n'est jamais lu depuis la requête : seul le retour Google le place en session.
        $fromGoogle = ! empty($reg['from_google']);

        $data = $request->validate([
            'prenom' => 'required|string|max:100',
            'nom' => 'required|string|max:100',
            'telephone' => 'nullable|string|max:30',
            'password' => $fromGoogle ? 'nullable' : 'required|string|min:8|max:255|confirmed',
        ], [
            'nom.required' => 'Le nom est obligatoire.',
            'prenom.required' => 'Le prénom est obligatoire.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        if ($erreur = $this->emailDejaPris($reg['email'])) {
            session()->forget('affiliate_registration');

            return redirect()->route('affiliate.register')->withErrors(['email' => $erreur]);
        }

        $affiliate = Affiliate::create([
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'email' => $reg['email'],
            'telephone' => $data['telephone'] ?? null,
            // Compte Google : mot de passe aléatoire, la connexion se fait avec Google
            // (ou après « Mot de passe oublié »).
            'password' => Hash::make($fromGoogle ? Str::random(40) : $data['password']),
            'code_parrainage' => Affiliate::genererCodeParrainage(),
            'actif' => true,
            'dernier_acces' => now(),
        ]);
        $affiliate->forceFill(['email_verified_at' => now()])->save();

        try {
            \Illuminate\Support\Facades\Mail::to($affiliate->email)->queue(new \App\Mail\BienvenueAffilie($affiliate));
        } catch (Throwable $e) {
            report($e); // Le compte reste créé même si le mail échoue
        }

        session()->forget('affiliate_registration');
        Auth::guard('affiliate')->login($affiliate);
        $request->session()->regenerate();

        return redirect()->route('affiliate.dashboard')
            ->with('success', 'Bienvenue ! Votre compte affilié est actif.');
    }

    // Connexion / inscription avec Google : même adresse de retour que les
    // organisateurs, la cible « affilié » est retenue en session.
    public function googleRedirect()
    {
        if (! config('services.google.client_id')) {
            return redirect()->route('affiliate.login')->withErrors(['email' => 'Authentification Google non configurée.']);
        }
        return app(\App\Http\Controllers\GoogleAuthController::class)->redirectAffilie();
    }

    // Appelé par le retour Google quand la cible est « affilié »
    public static function retourGoogle(string $email, ?string $nom)
    {
        $affiliate = Affiliate::whereRaw('LOWER(email) = ?', [Str::lower($email)])->first();
        if ($affiliate) {
            if (! $affiliate->actif) {
                return redirect()->route('affiliate.login')->withErrors(['email' => 'Votre compte a été désactivé. Contactez le support.']);
            }
            Auth::guard('affiliate')->login($affiliate);
            request()->session()->regenerate();
            $affiliate->update(['dernier_acces' => now()]);

            return redirect()->intended(route('affiliate.dashboard'));
        }

        if (User::whereRaw('LOWER(email) = ?', [Str::lower($email)])->exists()) {
            return redirect()->route('affiliate.login')->withErrors(['email' => 'Cet email est déjà utilisé par un compte organisateur.']);
        }

        session(['affiliate_registration' => [
            'email' => Str::lower($email),
            'email_verified' => true,
            'from_google' => true,
            'google_name' => (string) $nom,
        ]]);

        return redirect()->route('affiliate.register.identity');
    }

    // Deconnexion de l'affilie
    public function logout(Request $request)
    {
        Auth::guard('affiliate')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('affiliate.login');
    }
}
