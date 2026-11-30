<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Evenement;
use App\Models\ScanAccessCode;
use App\Models\Log;
use App\Services\AgentScanStatisticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ScanController extends Controller
{
    // Page principale du scan : choix d'événement ou affichage des scans
    public function index(Request $request, AgentScanStatisticsService $statistics)
    {
        $accessEvenementId = session('scan_access_evenement_id'); // Événement sélectionné via code d'accès
        $accessEvenement = null;

        if ($accessEvenementId) {
            $accessEvenement = Evenement::find($accessEvenementId);
        }

        if (!$accessEvenement) {
            // Pas d'accès : sélection d'événement. Seuls les événements encore
            // scannables (à venir ou en cours, 12 h après le début) sont proposés.
            $evenements = Evenement::where('user_id', '=', Auth::id())
                ->ouvertsAuxActions()
                ->orderByRaw("CASE statut
                    WHEN 'publié' THEN 1
                    WHEN 'brouillon' THEN 2
                    WHEN 'terminé' THEN 3
                    WHEN 'annulé' THEN 4
                    ELSE 5
                END")
                ->orderBy('date_event', 'desc')
                ->get();

            return view('admin.scan.access', compact('evenements') + $this->historique($request));
        }

        // Récupère les scans récents et statistiques pour l'événement
        $selectedEvent = $accessEvenement->id;

        $scanQuery = Log::where('type_operation', 'scan')
            ->with(['ticket.evenement'])
            ->whereHas('ticket', function ($q) use ($selectedEvent) {
                $q->where('evenement_id', '=', $selectedEvent); // Filtre par événement
            });

        $scans = $scanQuery->orderByDesc('created_at')->limit(50)->get();

        $stats = $statistics->evenement($selectedEvent);

        return view('admin.scan.index', compact('accessEvenement', 'scans', 'stats', 'selectedEvent'));
    }

    // Historique paginé des scans de l'organisateur (tous ses événements, y
    // compris terminés), filtrable par événement, agent et résultat.
    private function historique(Request $request): array
    {
        $idsEvenements = Evenement::where('user_id', Auth::id())->pluck('id');
        $filtres = [
            'evenement' => $request->integer('h_evenement') ?: null,
            'agent' => $request->input('h_agent'),
            'resultat' => in_array($request->input('h_resultat'), ['valide', 'refuse'], true) ? $request->input('h_resultat') : null,
        ];

        $requete = Log::where('type_operation', 'scan')
            ->with(['ticket:id,evenement_id,nom_acheteur,nom_tarif,code_unique', 'ticket.evenement:id,titre', 'agent:id,nom'])
            ->whereHas('ticket', fn ($q) => $q->whereIn('evenement_id', $filtres['evenement'] ? [$filtres['evenement']] : $idsEvenements))
            ->when($filtres['agent'] === 'organisateur', fn ($q) => $q->whereNull('agent_id'))
            ->when(ctype_digit((string) $filtres['agent']), fn ($q) => $q->where('agent_id', (int) $filtres['agent']))
            ->when($filtres['resultat'] === 'valide', fn ($q) => $q->where('details->resultat', 'valide'))
            ->when($filtres['resultat'] === 'refuse', fn ($q) => $q->where(fn ($r) => $r->where('details->resultat', '!=', 'valide')->orWhereNull('details->resultat')))
            ->orderByDesc('created_at')->orderByDesc('id');

        return [
            'historiqueScans' => $requete->paginate(20, ['*'], 'h_page')->withQueryString(),
            'historiqueFiltres' => $filtres,
            'historiqueEvenements' => Evenement::where('user_id', Auth::id())->orderByDesc('date_event')->get(['id', 'titre', 'date_event']),
            'historiqueAgents' => \App\Models\Agent::whereIn('evenement_id', $filtres['evenement'] ? [$filtres['evenement']] : $idsEvenements)
                ->orderBy('nom')->get(['id', 'nom', 'evenement_id']),
        ];
    }

    // Vérifie un code d'accès scan pour un événement donné
    public function verifierAccessCode(Request $request)
    {
        $evenementId = $request->input('evenement_id');
        $code = strtoupper(trim($request->input('code')));

        if (!$evenementId || !$code) {
            return response()->json([
                'success' => false,
                'message' => 'Veuillez sélectionner un événement et entrer un code d\'accès.', // Paramètres manquants
            ]);
        }

        $evenement = Evenement::where('id', '=', $evenementId)
            ->where('user_id', '=', Auth::id()) // Vérification de propriété
            ->first();
            

        if (!$evenement) {
            return response()->json([
                'success' => false,
                'message' => 'Événement introuvable ou non autorisé.',
            ]);
        }

        if ($evenement->evenementPasse()) {
            return response()->json([
                'success' => false,
                'message' => 'Cet événement est terminé : le scan n\'est plus possible. Consultez l\'historique des scans.',
            ]);
        }

        $accessCode = ScanAccessCode::where('code', '=', $code)
            ->where('evenement_id', '=', $evenementId)
            ->where('actif', '=', true) // Code actif uniquement
            ->with('evenement')
            ->first();

        if (!$accessCode) {
            return response()->json([
                'success' => false,
                'message' => 'Code d\'accès invalide ou désactivé pour cet événement.',
            ]);
        }

        session(['scan_access_evenement_id' => $accessCode->evenement_id]); // Stocke l'accès en session

        return response()->json([
            'success' => true,
            'message' => 'Accès autorisé pour l\'événement : ' . $accessCode->evenement->titre,
            'evenement' => [
                'id' => $accessCode->evenement_id,
                'titre' => $accessCode->evenement->titre,
            ],
        ]);
    }

    // Réinitialise l'accès scan (changement d'événement)
    public function clearAccess()
    {
        session()->forget('scan_access_evenement_id'); // Supprime l'accès de la session

        return redirect()->route('scan.index');
    }

    // Rafraîchit les stats et les scans récents de l'événement (AJAX polling)
    public function historiqueJson(Request $request, AgentScanStatisticsService $statistics)
    {
        $accessEvenementId = session('scan_access_evenement_id');

        if (!$accessEvenementId) {
            return response()->json([
                'stats' => null,
                'scans' => [],
            ]);
        }

        $scanQuery = Log::where('type_operation', 'scan')
            ->with(['ticket.evenement'])
            ->whereHas('ticket', function ($q) use ($accessEvenementId) {
                $q->where('evenement_id', '=', $accessEvenementId);
            });

        $scans = $scanQuery->orderByDesc('created_at')->limit(50)->get();

        $stats = $statistics->evenement((int) $accessEvenementId);

        return response()->json([
            'stats' => $stats,
            'scans' => $scans->map(function ($scan) {
                $details = is_array($scan->details) ? $scan->details : json_decode($scan->details, true);

                return [
                    'id' => $scan->id,
                    'resultat' => $details['resultat'] ?? 'inconnu',
                    'raison' => $details['raison'] ?? null,
                    'nom' => $scan->ticket?->nom_acheteur,
                    'evenement' => $scan->ticket?->evenement?->titre,
                    'date' => $scan->created_at?->format('d/m/Y H:i'),
                    'heure' => $scan->created_at?->format('H:i'),
                    'jour' => $scan->created_at?->format('d/m/Y'),
                ];
            }),
        ]);
    }

    // Vérifie et valide un ticket par son code QR
    public function verifier(Request $request)
    {
        $code = $request->input('code');

        if (!$code) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun code fourni.',
            ]);
        }

        $accessEvenementId = session('scan_access_evenement_id');

        if (!$accessEvenementId) {
            return response()->json([
                'success' => false,
                'message' => 'Accès non autorisé. Veuillez d\'abord entrer un code d\'accès.', // Pas de session de scan
                'type' => 'no_access',
            ]);
        }

        $ticket = Ticket::with('evenement', 'tarif')
            ->where('code_unique', Ticket::normaliserCodeSaisi($code))
            ->first();

        // Un billet jamais délivré (paiement en attente, échoué ou non confirmé)
        // ne peut pas être présenté par un client : on le traite comme inexistant.
        if ($ticket && ! in_array($ticket->statut_paiement, ['payé', 'remboursé'], true)) {
            $ticket = null;
        }

        if (!$ticket) {
            // Ticket introuvable : log et retourne erreur
            Log::create([
                'type_operation' => 'scan',
                'details' => [
                    'code' => $code,
                    'resultat' => 'invalide',
                    'raison' => 'ticket_introuvable',
                    'agent' => Auth::id(),
                    'evenement_id' => $accessEvenementId,
                ],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ticket introuvable. Ce code n\'existe pas dans notre systeme.',
                'type' => 'not_found',
            ]);
        }

        if ($ticket->evenement_id !== $accessEvenementId) {
            // Mauvais événement : log et retourne erreur
            Log::create([
                'ticket_id' => $ticket->id,
                'type_operation' => 'scan',
                'details' => [
                    'code' => $code,
                    'resultat' => 'invalide',
                    'raison' => 'evenement_non_autorise',
                    'agent' => Auth::id(),
                ],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ce ticket ne correspond pas à l\'événement que vous scannéz.',
                'type' => 'wrong_event',
            ]);
        }

        if ($ticket->statut_paiement === 'remboursé') {
            // Ticket remboursé : log et retourne erreur
            Log::create([
                'ticket_id' => $ticket->id,
                'type_operation' => 'scan',
                'details' => [
                    'code' => $code,
                    'resultat' => 'invalide',
                    'raison' => 'ticket_rembourse',
                    'agent' => Auth::id(),
                ],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ticket remboursé. Ce ticket n\'est plus valide.',
                'type' => 'refunded',
            ]);
        }

        if ($ticket->annule) {
            // Ticket annulé (erreur d'impression, billet physique invalidé) : log et retourne erreur
            Log::create([
                'ticket_id' => $ticket->id,
                'type_operation' => 'scan',
                'details' => [
                    'code' => $code,
                    'resultat' => 'invalide',
                    'raison' => 'ticket_annule',
                    'agent' => Auth::id(),
                ],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ce ticket a été annulé et n\'est plus valide.',
                'type' => 'cancelled',
            ]);
        }

        // Vérification du jour : l'événement doit avoir une session aujourd'hui
        $jourScan = $ticket->evenement->jourScanActuel();

        // Billet rattaché à un jour précis : il n'est valable que ce jour-là.
        if ($ticket->evenement_date_id !== null) {
            $jourBillet = $ticket->jour()->first();
            $libelle = $jourBillet?->libelle() ?? 'le jour prévu';
            $dateLabel = $jourBillet?->date_debut?->isoFormat('ddd D MMM') ?? '';

            if (! $jourBillet) {
                Log::create([
                    'ticket_id' => $ticket->id,
                    'type_operation' => 'scan',
                    'details' => [
                        'code' => $code,
                        'resultat' => 'invalide',
                        'raison' => 'jour_billet_introuvable',
                        'agent' => Auth::id(),
                    ],
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Le jour associé à ce billet est introuvable.',
                    'type' => 'wrong_day',
                ]);
            }

            $memeSession = $jourScan !== null && (int) $jourScan->id === (int) $jourBillet->id;

            if (! $memeSession) {
                if (now()->lt($jourBillet->date_debut)) {
                    $raison = 'billet_autre_jour';
                    $message = "Ce billet est valable {$libelle} ({$dateLabel}). Revenez ce jour-là.";
                    $type = 'wrong_day';

                    if (now()->toDateString() === $jourBillet->date_debut->toDateString()) {
                        $raison = 'session_pas_commencee';
                        $message = 'La session de ce billet commence à '.$jourBillet->date_debut->format('H:i').'. Revenez à cette heure.';
                        $type = 'not_started';
                    }
                } elseif (now()->gt($jourBillet->finFenetreScan())) {
                    $raison = 'billet_autre_jour';
                    $message = "Ce billet était valable {$libelle} ({$dateLabel}). Il n'est plus valable.";
                    $type = 'wrong_day';
                } else {
                    $raison = 'billet_autre_session';
                    $message = "Ce billet n'est pas valable pour la session en cours. Il est valable {$libelle} ({$dateLabel}).";
                    $type = 'wrong_day';
                }

                Log::create([
                    'ticket_id' => $ticket->id,
                    'type_operation' => 'scan',
                    'details' => [
                        'code' => $code,
                        'resultat' => 'invalide',
                        'raison' => $raison,
                        'agent' => Auth::id(),
                    ],
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'type' => $type,
                ]);
            }
        }

        if (! $jourScan) {
            // Aucune session prévue aujourd'hui
            Log::create([
                'ticket_id' => $ticket->id,
                'type_operation' => 'scan',
                'details' => [
                    'code' => $code,
                    'resultat' => 'invalide',
                    'raison' => 'pas_de_session_aujourdhui',
                    'agent' => Auth::id(),
                ],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'L\'événement n\'a pas de session prévue aujourd\'hui. Consultez les dates de l\'événement.',
                'type' => 'no_session',
            ]);
        }

        // Vérification de l'heure : scan autorisé entre l'heure de début et +6h (tolérance)
        $maintenant = now();
        if ($maintenant->lt($jourScan->date_debut)) {
            Log::create([
                'ticket_id' => $ticket->id,
                'type_operation' => 'scan',
                'details' => [
                    'code' => $code,
                    'resultat' => 'invalide',
                    'raison' => 'session_pas_commencee',
                    'agent' => Auth::id(),
                    'debut' => $jourScan->date_debut->toDateTimeString(),
                ],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'La session d\'aujourd\'hui commence à '.$jourScan->date_debut->format('H:i').'. Revenez à cette heure.',
                'type' => 'not_started',
            ]);
        }

        if ($maintenant->gt($jourScan->finFenetreScan())) {
            Log::create([
                'ticket_id' => $ticket->id,
                'type_operation' => 'scan',
                'details' => [
                    'code' => $code,
                    'resultat' => 'invalide',
                    'raison' => 'session_terminee',
                    'agent' => Auth::id(),
                ],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'La session d\'aujourd\'hui est terminée. Revenez un autre jour de l\'événement.',
                'type' => 'session_ended',
            ]);
        }

        // 1 scan par session : déjà scanné avec succès sur cette fenêtre ?
        if ($ticket->dejaScanneEntre($jourScan->date_debut, $jourScan->finFenetreScan())) {
            Log::create([
                'ticket_id' => $ticket->id,
                'type_operation' => 'scan',
                'details' => [
                    'code' => $code,
                    'resultat' => 'deja_utilise',
                    'raison' => 'ticket_deja_scanne_pour_session',
                    'agent' => Auth::id(),
                ],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ce billet a déjà été scanné pour cette session. Il reste valable pour les prochains jours de l\'événement.',
                'type' => 'already_used_today',
                'ticket' => [
                    'code' => $ticket->code_unique,
                    'nom' => $ticket->nom_acheteur,
                    'evenement' => $ticket->evenement->titre,
                    'nom_tarif' => $ticket->nom_tarif,
                ],
            ]);
        }

        Log::create([ // Log du scan réussi
            'ticket_id' => $ticket->id,
            'type_operation' => 'scan',
            'details' => [
                'code' => $code,
                'resultat' => 'valide',
                'agent' => Auth::id(),
            ],
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ticket valide ! Accès autorisé.',
            'type' => 'valid',
            'ticket' => [
                'code' => $ticket->code_unique,
                'nom' => $ticket->nom_acheteur,
                'email' => $ticket->email_acheteur,
                'evenement' => $ticket->evenement->titre,
                'nom_tarif' => $ticket->nom_tarif,
                'montant' => number_format($ticket->montant, 0, ',', ' ') . ' FCFA',
            ],
        ]);
    }
}
