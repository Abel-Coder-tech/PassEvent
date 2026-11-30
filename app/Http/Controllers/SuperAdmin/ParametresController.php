<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class ParametresController extends Controller
{
    public function index()
    {
        $commissionPhysique = Setting::getFloat('commission_physique', \App\Models\LotPhysique::TAUX_AUTO);
        $commissionDefaut = Setting::commissionParDefaut();

        return view('superadmin.parametres.index', compact('commissionPhysique', 'commissionDefaut'));
    }

    // Taux de commission PaxEvent par défaut (ventes), utilisé quand ni
    // l'événement ni l'organisateur n'ont de taux propre.
    public function updateCommissionDefaut(Request $request)
    {
        $validated = $request->validate([
            'commission_defaut' => 'required|numeric|min:0|max:100',
        ], [
            'commission_defaut.required' => 'Le taux de commission est obligatoire.',
            'commission_defaut.numeric' => 'Le taux doit être un nombre.',
            'commission_defaut.min' => 'Le taux ne peut pas être négatif.',
            'commission_defaut.max' => 'Le taux ne peut pas dépasser 100%.',
        ]);

        Setting::set('commission_defaut', (float) $validated['commission_defaut']);

        return back()->with('success', 'Le taux de commission par défaut a été mis à jour.');
    }

    public function updateCommissionPhysique(Request $request)
    {
        $validated = $request->validate([
            'commission_physique' => 'required|numeric|min:0|max:100',
        ], [
            'commission_physique.required' => 'Le taux de commission est obligatoire.',
            'commission_physique.numeric' => 'Le taux doit être un nombre.',
            'commission_physique.min' => 'Le taux ne peut pas être négatif.',
            'commission_physique.max' => 'Le taux ne peut pas dépasser 100%.',
        ]);

        Setting::set('commission_physique', (float) $validated['commission_physique']);

        return back()->with('success', 'Le taux de commission des tickets physiques a été mis à jour.');
    }
}
