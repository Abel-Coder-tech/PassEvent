<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Services\AgentScanStatisticsService;
use App\Models\Evenement;
use App\Mail\AgentAssigned;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AgentController extends Controller
{
    // Hub Agents : point d'entrée unique (scan + vente)
    public function index()
    {
        $user = auth()->user();
        $evenementIds = $user->evenements->pluck('id');

        $scanTotal = Agent::whereIn('evenement_id', $evenementIds)->count();
        $scanActifs = Agent::whereIn('evenement_id', $evenementIds)->where('actif', true)->count();
        $dernierScan = Agent::whereIn('evenement_id', $evenementIds)->whereNotNull('dernier_acces')->max('dernier_acces');

        $venteTotal = \App\Models\AgentVente::whereHas('evenement', fn ($q) => $q->where('user_id', $user->id))->count();
        $venteActifs = \App\Models\AgentVente::whereHas('evenement', fn ($q) => $q->where('user_id', $user->id))->where('actif', true)->count();
        $venteStats = \App\Models\Ticket::whereHas('agentVente.evenement', fn ($q) => $q->where('user_id', $user->id))
            ->delivrables()
            ->selectRaw('COUNT(*) as tickets, COALESCE(SUM(montant),0) as montant')
            ->first();

        return view('admin.agents.hub', [
            'scanTotal' => $scanTotal,
            'scanActifs' => $scanActifs,
            'dernierScan' => $dernierScan ? \Illuminate\Support\Carbon::parse($dernierScan) : null,
            'venteTotal' => $venteTotal,
            'venteActifs' => $venteActifs,
            'venteTickets' => (int) ($venteStats->tickets ?? 0),
            'venteMontant' => (float) ($venteStats->montant ?? 0),
        ]);
    }

    // Liste des agents de scan
    public function listeScan()
    {
        $agents = Agent::with('evenement')->whereIn('evenement_id', auth()->user()->evenements->pluck('id'))->orderBy('created_at', 'desc')->paginate(\App\Support\PerPage::resolve()); // Agents liés aux événements de l'utilisateur
        return view('admin.agents.index', compact('agents'));
    }

    // Étape 1 : choix du type d'agent
    public function create(Request $request)
    {
        $type = $this->normaliserType($request->query('type'));
        $evenements = auth()->user()->evenements()->ouvertsAuxActions()->orderBy('date_event')->get();

        return view('admin.agents.create', [
            'evenements' => $evenements,
            'type' => $type,
            'etape' => $type ? 2 : 1,
        ]);
    }

    // Étape 2 : création selon le type choisi
    public function store(Request $request)
    {
        $type = $this->normaliserType($request->input('type'));
        if (! $type) {
            return redirect()->route('admin.agents.create')->with('error', 'Veuillez choisir un type d\'agent.');
        }

        return $type === 'vente'
            ? $this->storeVente($request)
            : $this->storeScan($request);
    }

    private function normaliserType(?string $type): ?string
    {
        return in_array($type, ['scan', 'vente'], true) ? $type : null;
    }

    // Crée un nouvel agent de scan après validation et vérification des limites
    private function storeScan(Request $request)
    {
        try {
            $request->validate([
                'nom' => 'required|string|max:255',
                'email' => 'required|email:filter|max:255',
                'evenement_id' => ['required', Rule::exists('evenement', 'id')->where(function ($q) {
                    $q->where('user_id', auth()->id());
                })],
            ], [
                'nom.required' => 'Le nom est obligatoire.',
                'email.required' => 'L\'email est obligatoire.',
                'email.unique' => 'Cet email est déjà utilisé par un autre agent.',
                'evenement_id.required' => 'Veuillez sélectionner un événement.',
                'evenement_id.exists' => 'L\'événement sélectionné est invalide.',
            ]);
        } catch (ValidationException $e) {
            ActivityLogger::failure('agent_scan.create', 'Validation échouée (création agent scan)', null, [
                'errors' => array_keys($e->errors()),
                'email' => $request->input('email'),
            ], $request);
            throw $e;
        }

        if (\App\Services\EmailAgent::occupeScan($request->email)) {
            throw ValidationException::withMessages(['email' => 'Cet email est déjà utilisé par un autre agent.']);
        }

        $evenement = Evenement::findOrFail($request->evenement_id);

        // Même règle que l'agent de vente : plus d'affectation après la fin
        // (12 h après le début de la dernière session)
        if ($evenement->evenementPasse()) {
            ActivityLogger::failure('agent_scan.create', 'Événement déjà passé', $evenement, ['email' => $request->email], $request);
            return back()->withInput()->with('error', 'Cet événement est déjà passé : impossible d\'y affecter un agent de scan.');
        }

        $nbActifs = $evenement->agents()->where('actif', true)->count();
        $limite = $evenement->limiteAgentsScan();
        if ($limite !== null && $nbActifs >= $limite) {
            ActivityLogger::failure('agent_scan.create', 'Limite d\'agents de scan atteinte', $evenement, ['limite' => $limite, 'email' => $request->email], $request);
            return back()->withInput()->with('error', "Maximum de {$limite} agents de scan atteint pour cet événement. Désactivez d'abord un agent existant avant d'en créer un nouveau.");
        }

        $emailExiste = \App\Services\EmailAgent::occupeVente($request->email);
        if ($emailExiste) { // Un email ne peut pas être utilisé pour un scan ET une vente
            ActivityLogger::failure('agent_scan.create', 'Email déjà utilisé par un agent de vente', $evenement, ['email' => $request->email], $request);
            return back()->withInput()->with('error', 'Cet email est déjà utilisé par un agent de vente. Un agent ne peut pas être à la fois scan et vente.');
        }

        $motDePasse = Str::random(10); // Mot de passe aléatoire envoyé par email
        $codeAcces = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT); // Code PIN à 4 chiffres

        $agent = Agent::create([
            'nom' => $request->nom,
            'email' => $request->email,
            'password' => Hash::make($motDePasse),
            'evenement_id' => $evenement->id,
            'code_acces' => Hash::make($codeAcces),
            'actif' => true,
        ]);

        try {
            Mail::to($agent->email)->send(new AgentAssigned($agent, $motDePasse, $codeAcces));
        } catch (\Exception $e) {
            // L'agent est créé même si l'email échoue
        }

        ActivityLogger::success('agent_scan.create', 'Agent de scan créé : ' . $agent->nom, $agent, [
            'agent_id' => $agent->id,
            'email' => $agent->email,
            'evenement_id' => $agent->evenement_id,
        ], $request);

        return redirect()->route('admin.agents.scan')->with('success', 'Agent de scan créé avec succès. Un email lui a été envoyé.');
    }

    // Crée un agent de vente
    private function storeVente(Request $request)
    {
        try {
            $validated = $request->validate([
                'nom' => 'required|string|max:255',
                'email' => 'required|email:filter|max:255',
                'evenement_id' => ['required', Rule::exists('evenement', 'id')->where(function ($q) {
                    $q->where('user_id', auth()->id());
                })],
            ], [
                'nom.required' => 'Le nom est obligatoire.',
                'email.required' => 'L\'email est obligatoire.',
                'email.unique' => 'Cet email est déjà utilisé par un autre agent de vente.',
                'evenement_id.required' => 'Veuillez sélectionner un événement.',
                'evenement_id.exists' => 'L\'événement sélectionné est invalide.',
            ]);
        } catch (ValidationException $e) {
            ActivityLogger::failure('agent_vente.create', 'Validation échouée (création agent vente)', null, [
                'errors' => array_keys($e->errors()),
                'email' => $request->input('email'),
            ], $request);
            throw $e;
        }

        if (\App\Services\EmailAgent::occupeVente($validated['email'])) {
            throw ValidationException::withMessages(['email' => 'Cet email est déjà utilisé par un autre agent de vente.']);
        }

        $evenement = Evenement::findOrFail($validated['evenement_id']);

        if ($evenement->evenementPasse()) {
            ActivityLogger::failure('agent_vente.create', 'Événement déjà passé', $evenement, ['email' => $validated['email']], $request);
            return back()->withInput()->with('error', 'Cet événement est déjà passé : impossible d\'y affecter un agent de vente.');
        }

        $nbActifs = $evenement->agentsVentes()->where('actif', true)->count();
        $limite = $evenement->limiteAgentsVente();
        if ($limite !== null && $nbActifs >= $limite) {
            ActivityLogger::failure('agent_vente.create', 'Limite d\'agents de vente atteinte', $evenement, ['limite' => $limite, 'email' => $validated['email']], $request);
            return back()->withInput()->with('error', "Maximum de {$limite} agents de vente atteint pour cet événement. Désactivez d'abord un agent existant avant d'en créer un nouveau.");
        }

        $emailExiste = \App\Services\EmailAgent::occupeScan($validated['email']);
        if ($emailExiste) {
            ActivityLogger::failure('agent_vente.create', 'Email déjà utilisé par un agent de scan', $evenement, ['email' => $validated['email']], $request);
            return back()->withInput()->with('error', 'Cet email est déjà utilisé par un agent de scan. Un agent ne peut pas être à la fois scan et vente.');
        }

        $motDePasse = Str::random(10);

        $agent = \App\Models\AgentVente::create([
            'nom' => $validated['nom'],
            'email' => $validated['email'],
            'password' => Hash::make($motDePasse),
            'evenement_id' => $evenement->id,
        ]);

        try {
            Mail::to($agent->email)->send(new \App\Mail\AgentVenteAssigned($agent, $motDePasse));
        } catch (\Exception $e) {
            // L'agent est créé même si l'email échoue
        }

        ActivityLogger::success('agent_vente.create', 'Agent de vente créé : ' . $agent->nom, $agent, [
            'agent_id' => $agent->id,
            'email' => $agent->email,
            'evenement_id' => $agent->evenement_id,
        ], $request);

        return redirect()->route('admin.agents-vente.index')->with('success', 'Agent de vente créé avec succès. Un email lui a été envoyé.');
    }

    // Affiche les détails et statistiques d'un agent de scan
    public function show(Agent $agent, AgentScanStatisticsService $statisticsService)
    {
        if ($agent->evenement->user_id !== auth()->id()) {
            abort(403); // Vérification de propriété
        }

        $agent->load('evenement');

        // Stats et historique limités à l'événement actuellement assigné
        $stats = $statisticsService->adminStats($agent, $agent->evenement_id);

        $logs = $agent->logsEvenement($agent->evenement_id)
            ->latest('created_at')
            ->paginate(\App\Support\PerPage::resolve())
            ->appends(request()->query());

        $statsGlobales = $statisticsService->adminStats($agent);
        $logsGlobaux = $agent->logsGlobaux()
            ->paginate(\App\Support\PerPage::resolve(), ['*'], 'page_logs')
            ->appends(request()->query());

        return view('admin.agents.show', compact('agent', 'stats', 'logs', 'statsGlobales', 'logsGlobaux'));
    }

    // Affiche le formulaire de modification / réaffectation d'un agent de scan
    public function edit(Agent $agent)
    {
        if ($agent->evenement->user_id !== auth()->id()) {
            abort(403); // Vérification de propriété
        }

        $reaffectable = $agent->peutEtreReaffecte();

        // Cibles de réaffectation : événements à venir de l'organisateur, hors annulation
        $evenements = Evenement::where('user_id', auth()->id())
            ->ouvertsAuxActions()
            ->orderBy('date_event')
            ->get();

        return view('admin.agents.edit', compact('agent', 'evenements', 'reaffectable'));
    }

    // Met à jour l'agent (identité, éventuellement réaffectation à un autre événement)
    public function update(Request $request, Agent $agent)
    {
        if ($agent->evenement->user_id !== auth()->id()) {
            abort(403); // Vérification de propriété
        }

        $reaffectable = $agent->peutEtreReaffecte();

        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'email' => ['required', 'email:filter', 'max:255'],
            'evenement_id' => ['required', Rule::exists('evenement', 'id')->where(function ($q) {
                $q->where('user_id', auth()->id());
            })],
        ], [
            'nom.required' => 'Le nom est obligatoire.',
            'email.required' => 'L\'email est obligatoire.',
            'email.unique' => 'Cet email est déjà utilisé par un autre agent.',
            'evenement_id.required' => 'Veuillez sélectionner un événement.',
            'evenement_id.exists' => 'L\'événement sélectionné est invalide.',
        ]);

        if (\App\Services\EmailAgent::occupeScan($validated['email'], $agent->id)) {
            return back()->withErrors(['email' => 'Cet email est déjà utilisé par un autre agent.']);
        }

        $changementEvenement = (int) $validated['evenement_id'] !== (int) $agent->evenement_id;

        if ($changementEvenement) {
            if (! $reaffectable) {
                return back()->withErrors(['evenement_id' => 'Cet agent est actif sur un événement à venir : désactivez-le avant de le réaffecter.']);
            }

            $cible = Evenement::findOrFail($validated['evenement_id']);

            if ($cible->evenementPasse()) {
                return back()->withErrors(['evenement_id' => 'Cet événement est déjà passé : impossible d\'y affecter un agent.']);
            }

            if (in_array($cible->statut, ['annulé', 'terminé'], true)) {
                return back()->withErrors(['evenement_id' => 'Cet événement n\'accepte plus d\'agents de scan.']);
            }

            if ($agent->actif) {
                $nbActifs = $cible->agents()->where('actif', true)->count();
                $limite = $cible->limiteAgentsScan();
                if ($limite !== null && $nbActifs >= $limite) {
                    return back()->withErrors(['evenement_id' => "Maximum de {$limite} agents de scan atteint pour cet événement. Désactivez d'abord un agent existant."]);
                }
            }
        }

        $emailVente = \App\Services\EmailAgent::occupeVente($validated['email']);
        if ($emailVente) { // Un email ne peut pas être utilisé pour un scan ET une vente
            return back()->withErrors(['email' => 'Cet email est déjà utilisé par un agent de vente. Un agent ne peut pas être à la fois scan et vente.']);
        }

        $agent->update([
            'nom' => $validated['nom'],
            'email' => $validated['email'],
            'evenement_id' => $validated['evenement_id'],
        ]);

        return redirect()->route('admin.agents.show', $agent)
            ->with('success', $changementEvenement
                ? 'Agent réaffecté avec succès.'
                : 'Agent mis à jour avec succès.');
    }

    // Active ou désactive un agent de scan
    public function toggleActif(Agent $agent)
    {
        if ($agent->evenement->user_id !== auth()->id()) {
            abort(403); // Vérification de propriété
        }
        $agent->update(['actif' => !$agent->actif]); // Bascule le statut
        if (! $agent->actif) {
            $agent->tokens()->delete();
        }
        $statut = $agent->actif ? 'activé' : 'désactivé';
        return redirect()->route('admin.agents.index')->with('success', "Agent {$statut} avec succès.");
    }

    // Supprime définitivement un agent de scan
    public function destroy(Agent $agent)
    {
        if ($agent->evenement->user_id !== auth()->id()) {
            abort(403); // Vérification de propriété
        }
        $agent->delete();
        return redirect()->route('admin.agents.index')->with('success', 'Agent supprimé avec succès.');
    }
}
