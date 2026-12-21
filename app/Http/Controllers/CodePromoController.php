<?php

namespace App\Http\Controllers;

use App\Models\CodePromo;
use App\Models\Evenement;
use App\Models\Tarif;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CodePromoController extends Controller
{
    /**
     * Page globale de gestion des codes promo
     */
    public function globalIndex(Request $request)
    {
        $user = Auth::user();
        $evenements = Evenement::where('user_id',"=", $user->id)
            ->orderBy('date_event', 'desc')
            ->get();

        $selectedEvent = $request->input('evenement_id');
        $q = $request->input('q');
        $statut = $request->input('statut');

        $query = CodePromo::with(['evenement', 'tarif'])
            ->whereHas('evenement', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });

        if ($selectedEvent) {
            $query->where('evenement_id', $selectedEvent);
        }

        if ($q) {
            $query->where('code', 'like', '%' . $q . '%');
        }

        if ($statut === 'utilise') {
            $query->where('nb_utilisations', '>', 0);
        } elseif ($statut === 'disponible') {
            $query->where('nb_utilisations', 0)->where('actif', true);
        } elseif ($statut === 'expire') {
            $query->where('date_expiration', '<', now());
        } elseif ($statut === 'inactif') {
            $query->where('actif', false);
        }

        $codesPromos = $query->orderByDesc('created_at')->paginate(\App\Support\PerPage::resolve());

        $stats = [
            'total' => (clone $query)->count(),
            'actifs' => (clone $query)->where('actif', true)->where('nb_utilisations', 0)->count(),
            'utilises' => (clone $query)->where('nb_utilisations', '>', 0)->count(),
            'reduction_totale' => Ticket::whereIn('code_promo_utilise', (clone $query)->pluck('code'))
                ->sum('montant_reduction'),
        ];

        $tarifs = $selectedEvent
            ? Tarif::where('evenement_id', $selectedEvent)->where('statut', 'actif')->get()
            : collect();

        return view('admin.codes-promos.index', compact(
            'codesPromos',
            'evenements',
            'selectedEvent',
            'q',
            'statut',
            'stats',
            'tarifs'
        ));
    }

    /**
     * Page de création (pleine page) d'un ou plusieurs codes promo
     */
    public function create(Request $request)
    {
        $evenements = Evenement::where('user_id', Auth::id())
            ->ouvertsAuxActions()
            ->with('tarifs')
            ->orderBy('date_event')
            ->get();

        $tarifsData = $evenements->mapWithKeys(fn ($event) => [
            $event->id => $event->tarifs->where('statut', 'actif')
                ->map(fn ($t) => ['id' => $t->id, 'label' => $t->getLabel(), 'prix' => (float) $t->prix])->values(),
        ]);

        $selectedEvent = $request->input('evenement_id');

        return view('admin.codes-promos.create', compact('evenements', 'tarifsData', 'selectedEvent'));
    }

    /**
     * Création globale de codes promo
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'evenement_id' => 'required|exists:evenement,id',
            'tarif_id' => ['required', Rule::exists('tarifs', 'id')->where(function ($q) use ($request) {
                $q->where('evenement_id', $request->input('evenement_id'));
            })],
            'type_reduction' => 'required|in:pourcentage,fixe',
            'valeur_reduction' => 'required|numeric|min:0.01',
            'prefixe' => 'nullable|string|max:10',
            'max_utilisations' => 'nullable|integer|min:1',
            'date_expiration' => 'nullable|date|after:now',
            'count' => 'nullable|integer|min:1|max:100',
        ], [
            "tarif_id.exists" => "Ce tarif n'appartient pas à l'événement choisi.",
            "date_expiration.after" => "La date d'expiration doit être dans le futur.",
            "count.max" => "Vous ne pouvez pas générer plus de 100 codes promo à la fois.",
            "max_utilisations.min" => "Le nombre maximum d'utilisations doit être au moins 1.",
            "count.min" => "Le nombre de codes promo à générer doit être au moins 1.",
            "valeur_reduction.min" => "La valeur de la réduction doit être au moins 0.01.",
            "evenement_id.exists" => "L'événement sélectionné n'existe pas.",
            "type_reduction.in" => "Le type de réduction doit être soit 'pourcentage' soit 'fixe'.",
        ]);

        // Règles précises selon le type de réduction.
        $tarif = Tarif::findOrFail($validated['tarif_id']);
        if ($validated['type_reduction'] === 'pourcentage' && (float) $validated['valeur_reduction'] > 100) {
            throw ValidationException::withMessages([
                'valeur_reduction' => 'Le pourcentage ne peut pas dépasser 100 %.',
            ]);
        }
        if ($validated['type_reduction'] === 'fixe' && (float) $validated['valeur_reduction'] > (float) $tarif->prix) {
            throw ValidationException::withMessages([
                'valeur_reduction' => 'La réduction ne peut pas dépasser le prix du tarif ('.number_format((float) $tarif->prix, 0, ',', ' ').' F).',
            ]);
        }

        // Vérifie que l'événement existe et qu'il appartient à l'utilisateur connecté avant d'autoriser l'action.
        $evenement = Evenement::findOrFail($validated['evenement_id']);

        if ($evenement->user_id !== Auth::id()) {
            abort(403);
        }

        // Règle métier : plus de codes promo sur un événement déjà passé
        if ($evenement->evenementPasse()) {
            return back()->with('error', 'Cet événement est déjà passé : impossible d\'y créer des codes promo.');
        }

        $count = $request->input('count', 1);
        $prefixe = strtoupper(trim($validated['prefixe'] ?? ''));

        for ($i = 0; $i < $count; $i++) {
            $suffixe = strtoupper(Str::random(6));
            $code = $prefixe ? $prefixe . '-' . $suffixe : $suffixe;

            // Assurez-vous que le code promo est unique
            while (CodePromo::where('code', $code)->exists()) {
                $suffixe = strtoupper(Str::random(6));
                $code = $prefixe ? $prefixe . '-' . $suffixe : $suffixe;
            }

            CodePromo::create([
                'evenement_id' => $validated['evenement_id'],
                'tarif_id' => $validated['tarif_id'],
                'code' => $code,
                'type_reduction' => $validated['type_reduction'],
                'valeur_reduction' => $validated['valeur_reduction'],
                'max_utilisations' => $validated['max_utilisations'] ?? null,
                'date_expiration' => $validated['date_expiration'] ?? null,
            ]);
        }

        return redirect()->route('admin.codes-promos.index')
            ->with('success', "$count code(s) promo généré(s) avec succès pour '{$evenement->titre}'.");
    }

    /**
     * Suppression d'un code promo
     */
    public function destroy(int $id)
    {
        $codePromo = CodePromo::findOrFail($id);

        // Vérifie que le code promo existe et qu'il appartient à l'utilisateur connecté avant d'autoriser l'action.
        if ($codePromo->evenement->user_id !== Auth::id()) {
            abort(403);
        }

        $codePromo->delete();

        return back()->with('success', 'Code promo supprimé.');
    }

    /**
     * Export CSV des codes promo
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $selectedEvent = $request->input('evenement_id');

        $query = CodePromo::with(['evenement', 'tarif'])
            ->whereHas('evenement', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });

        if ($selectedEvent) {
            $query->where('evenement_id', $selectedEvent);
        }

        if ($request->has('disponibles')) {
            $query->where('nb_utilisations', 0);
        }

        $codes = $query->get();

        $filename = "codes_promos_" . date('Y-m-d_His') . ".csv";

        return response()->streamDownload(function () use ($codes) {
            $out = fopen('php://output', 'w');

            // BOM UTF-8 pour Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Code', 'Événement', 'Tarif', 'Réduction', 'Max utilisations', 'Utilisations', 'Expiration', 'Statut'], ';');

            foreach ($codes as $code) {
                $reduction = $code->type_reduction === 'pourcentage'
                    ? $code->valeur_reduction . '%'
                    : number_format($code->valeur_reduction, 0, ',', ' ') . ' F';

                fputcsv($out, [
                    $code->code,
                    $code->evenement?->titre ?? '-',
                    $code->tarif?->getLabel() ?? '-',
                    $reduction,
                    $code->max_utilisations ?? 'Illimité',
                    $code->nb_utilisations,
                    $code->date_expiration?->format('d/m/Y') ?? 'Pas d\'expiration',
                    $code->nb_utilisations > 0 ? 'Utilisé' : ($code->actif ? 'Disponible' : 'Inactif'),
                ], ';');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
