<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

// Visite guidée de la première connexion de l'organisateur
class TutorielController extends Controller
{
    // Fermée ou terminée : on ne la montre plus jamais
    public function terminer(Request $request): Response
    {
        $user = $request->user();

        // L'équipe PaxEvent qui gère le compte ne consomme pas la visite de l'organisateur
        if (! $request->session()->has('gestion') && $user->tutoriel_vu_le === null) {
            $user->forceFill(['tutoriel_vu_le' => now()])->save();
        }

        return response()->noContent();
    }
}
