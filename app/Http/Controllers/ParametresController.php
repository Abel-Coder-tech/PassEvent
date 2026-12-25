<?php

namespace App\Http\Controllers;

use App\Http\Controllers\RetraitController;
use App\Models\NumeroRetrait;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ParametresController extends Controller
{
    // Page d'accueil des paramètres
    public function index()
    {
        return view('admin.parametres.index', [
            'numerosRetrait' => Auth::user()->numerosRetrait()->orderByDesc('id')->get(),
            'reseauxConfig' => RetraitController::RESEAUX_CONFIG,
        ]);
    }

    // Met à jour le profil de l'organisateur (nom, email, avatar)
    public function profil(Request $request)
    {
        $validated = $request->validate([
            'nom' => 'required|string|min:3|max:255',
            'organisation' => 'nullable|string|max:255',
            'email' => 'required|email:filter|unique:users,email,' . Auth::id(),
            'description' => 'nullable|string|max:500',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:512',
        ],
        [
            'nom.required' => 'Le nom est obligatoire.',
            'nom.min' => 'Le nom doit contenir au moins 3 caractères.',
            'nom.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'organisation.max' => 'Le nom de l\'organisation ne doit pas dépasser 255 caractères.',
            'email.required' => 'L\'email est obligatoire.',
            'email.email' => 'L\'email doit être une adresse email valide, sans accent ni espace.',
            'email.unique' => 'Cet email est déjà utilisé par un autre compte.',
            'description.max' => 'La description ne doit pas dépasser 500 caractères.',
            'avatar.image' => 'Le fichier doit être une image.',
            'avatar.mimes' => 'L\'image doit être au format JPG, JPEG ou PNG.',
            'avatar.max' => 'L\'image ne doit pas dépasser 512 Ko.',
        ]);

        $user = Auth::user();

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar); // Supprime l'ancien avatar
            }
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;
        }

        $user->update([
            'nom' => $validated['nom'],
            'organisation' => $validated['organisation'],
            'email' => $validated['email'],
            'description' => $validated['description'],
        ]);

        return back()->with('success', 'Profil mis a jour avec succes.');
    }

    // Supprime la photo de profil
    public function supprimerAvatar()
    {
        $user = Auth::user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->avatar = null;
            $user->save();
        }

        return back()->with('success', 'Photo de profil supprimee.');
    }

    // Modifie le mot de passe après vérification de l'ancien
    public function securite(Request $request)
    {
        $validated = $request->validate([
            'mot_de_passe_actuel' => 'required',
            'mot_de_passe' => 'required|string|min:8|max:255|confirmed',
        ]);

        if (!Hash::check($validated['mot_de_passe_actuel'], Auth::user()->mot_de_passe)) {
            return back()->withErrors(['mot_de_passe_actuel' => 'Le mot de passe actuel est incorrect.'])->withInput();
        }

        Auth::user()->update([
            'mot_de_passe' => Hash::make($validated['mot_de_passe']),
            'google_only' => false,
        ]);

        return back()->with('success', 'Mot de passe modifie avec succes.');
    }

    // Met à jour les préférences de notification par email
    public function notifications(Request $request)
    {
        $validated = $request->validate([
            'notif_email_evenement' => 'boolean',
            'notif_email_ticket' => 'boolean',
            'notif_email_paiement' => 'boolean',
            'notif_scan' => 'boolean',
        ]);

        Auth::user()->update([
            'notif_email_evenement' => $request->boolean('notif_email_evenement'),
            'notif_email_ticket' => $request->boolean('notif_email_ticket'),
            'notif_email_paiement' => $request->boolean('notif_email_paiement'),
            'notif_scan' => $request->boolean('notif_scan'),
        ]);

        return back()->with('success', 'Preferences de notification mises a jour.');
    }

    // Configure le code d'accès scan global
    public function scan(Request $request)
    {
        $validated = $request->validate([
            'code_acces_scan' => 'nullable|string|min:4|max:50',
        ]);

        Auth::user()->update([
            'code_acces_scan' => $validated['code_acces_scan'] ?: null,
        ]);

        return back()->with('success', 'Code d\' acces scan mis a jour.');
    }

    // Supprime définitivement le compte utilisateur (impossible avec des événements)
    public function supprimerCompte(Request $request)
    {
        $validated = $request->validate([
            'confirmation' => 'required|in:supprimer',
        ]);

        $user = Auth::user();

        if ($user->evenements()->exists()) {
            return back()->withErrors(['confirmation' => 'Impossible de supprimer un compte avec des evenements. Supprimez-les d\'abord.']); // Contrainte d'intégrité
        }

        Auth::logout();
        $user->mettreALaCorbeille($user->email); // corbeille : restaurable par PaxEvent

        return redirect('/login')->with('success', 'Votre compte a ete supprime.');
    }

    // Ajoute un numéro de retrait pour l'utilisateur connecté
    public function storeNumeroRetrait(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'operateur' => 'required|in:mtn,moov,celtiis',
            'nom' => 'required|string|max:255',
            'mobile' => 'required|string|max:50',
        ];
        $messages = [
            'operateur.required' => 'Veuillez choisir un opérateur.',
            'operateur.in' => 'L\'opérateur choisi est invalide.',
            'nom.required' => 'Le nom du bénéficiaire est obligatoire.',
            'nom.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'mobile.required' => 'Le numéro Mobile Money est obligatoire.',
            'mobile.max' => 'Le numéro ne doit pas dépasser 50 caractères.',
        ];

        // Un compte créé via Google n'a pas de mot de passe connu de l'utilisateur :
        // la session Google authentifiée suffit. Dès qu'il définit un mot de passe,
        // le champ est de nouveau exigé (google_only est remis à false).
        if (! $user->google_only) {
            $rules['password_numero'] = 'required|string';
            $messages['password_numero.required'] = 'Saisissez votre mot de passe pour confirmer.';
        }

        $validated = $request->validate($rules, $messages);

        // Sécurité : un numéro de retrait reçoit l'argent de l'organisateur.
        // Le mot de passe est exigé, même avec une session ouverte, sauf pour
        // les comptes 100 % Google qui n'en ont jamais eu.
        if (! $user->google_only && ! Hash::check($validated['password_numero'], (string) $user->getAuthPassword())) {
            return redirect(route('parametres.index').'#paiement')
                ->withErrors(['password_numero' => 'Mot de passe incorrect.'])
                ->withInput($request->except('password_numero'));
        }

        Auth::user()->numerosRetrait()->create([
            'operateur' => $validated['operateur'],
            'nom' => $validated['nom'],
            'mobile' => $validated['mobile'],
        ]);

        return redirect(route('parametres.index') . '#paiement')->with('success_numero_retrait', 'Numéro de retrait ajouté avec succès.');
    }

    // Supprime un numéro de retrait (source : l'utilisateur connecté uniquement)
    public function destroyNumeroRetrait(NumeroRetrait $numero)
    {
        if ($numero->user_id !== Auth::id()) {
            abort(403);
        }

        $numero->delete();

        return redirect(route('parametres.index') . '#paiement')->with('success_numero_retrait', 'Numéro de retrait supprimé.');
    }
}
