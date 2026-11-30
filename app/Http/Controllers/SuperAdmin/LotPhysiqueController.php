<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Mail\LotPhysiqueTransmis;
use App\Models\Evenement;
use App\Models\Log;
use App\Models\LotPhysique;
use App\Models\Message;
use App\Models\Tarif;
use App\Models\Ticket;
use App\Models\User;
use App\Services\LotPhysiquePdfService;
use App\Services\LotPhysiqueTemplatePdfService;
use App\Services\QrCodeService;
use App\Support\PerPage;
use App\Support\UploadError;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log as FacadesLog;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LotPhysiqueController extends Controller
{
    // Liste des lots de tickets physiques (recherche par organisateur ou événement)
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $lots = LotPhysique::with('evenement', 'user', 'tarif')
            ->where('externe', false)
            ->whereDoesntHave('evenement', fn ($e) => $e->where('interne', true))
            ->withCount(['tickets as nb_tickets'])
            ->withCount(['tickets as nb_annules' => fn ($q2) => $q2->where('annule', true)])
            ->withCount(['tickets as nb_scannes' => fn ($q2) => $q2->where('utilise', true)])
            ->when($q !== '', fn ($query) => $query
                ->where(function ($query) use ($q) {
                    $query->whereHas('user', fn ($u) => $u->where('nom', 'like', "%{$q}%"))
                        ->orWhereHas('evenement', fn ($e) => $e->where('titre', 'like', "%{$q}%"));
                })
            )
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve())
            ->withQueryString();

        return view('superadmin.lots-physiques.index', [
            'lots' => $lots,
            'q' => $q,
            'statsPhysiques' => $this->statistiquesPhysiques(),
        ]);
    }

    // Statistiques globales des tickets physiques + répartition par organisateur.
    // S'appuie sur User::statsPhysiques() pour rester cohérent avec les dashboards
    // organisateur et la fiche organisateur du super admin.
    private function statistiquesPhysiques(): array
    {
        $userIds = LotPhysique::query()->distinct()->pluck('user_id');

        $global = ['quantite' => 0, 'valeur' => 0.0, 'commission' => 0.0];
        $organisateurs = [];

        foreach (User::whereIn('id', $userIds)->where('interne', false)->orderBy('nom')->get(['id', 'nom']) as $user) {
            $stats = $user->statsPhysiques();

            if ($stats['quantite'] === 0 && $stats['commissionPayee'] <= 0) {
                continue;
            }

            $organisateurs[] = [
                'nom' => $user->nom,
                'quantite' => $stats['quantite'],
                'valeur' => $stats['valeur'],
                'commission' => $stats['commissionTotale'],
            ];

            $global['quantite'] += $stats['quantite'];
            $global['valeur'] += $stats['valeur'];
            $global['commission'] += $stats['commissionTotale'];
        }

        usort($organisateurs, fn ($a, $b) => $b['commission'] <=> $a['commission']);

        $global['valeur'] = round($global['valeur'], 2);
        $global['commission'] = round($global['commission'], 2);

        return ['global' => $global, 'organisateurs' => $organisateurs];
    }

    // Formulaire de création d'un lot
    public function create()
    {
        $organisateurs = User::where('role', 'admin')->where('interne', false)->orderBy('nom')->get();

        return view('superadmin.lots-physiques.create', compact('organisateurs'));
    }

    // Événements d'un organisateur (sélecteur dynamique)
    public function getEvenements(Request $request)
    {
        $request->validate(['user_id' => 'required|exists:users,id'
        ],[
            'user_id.required' => 'Veuillez sélectionner un organisateur.',
            'user_id.exists' => 'Organisateur invalide.',
        ]
        );

        // Événements encore en vente : à venir ou en cours (12 h après le début de
        // la dernière session), y compris un multijours dont le 1er jour est passé.
        $evenements = Evenement::where('user_id', $request->user_id)
            ->ouvertsAuxActions()
            ->orderBy('date_event', 'asc')
            ->get(['id', 'titre', 'date_event']);

        return response()->json(['evenements' => $evenements]);
    }

    // Tarifs d'un événement (sélecteur dynamique)
    public function getTarifs(Request $request)
    {
        $request->validate([
            'evenement_id' => 'required|exists:evenement,id'
        ], [
            'evenement_id.required' => 'Veuillez sélectionner un événement.',
            'evenement_id.exists' => 'Événement invalide.',
        ]);

        $evenement = Evenement::findOrFail($request->evenement_id);
        // Tous les tarifs de l'événement (même épuisés/désactivés) : le super admin
        // choisit le tarif pour lequel il veut générer la planche de tickets physiques.
        $tarifs = $evenement->tarifs()
            ->orderBy('prix')
            ->get(['id', 'nom', 'prix', 'statut']);

        return response()->json([
            'tarifs' => $tarifs,
            'gratuit' => (bool) $evenement->gratuit,
            'commission' => $evenement->commissionEffective(),
        ]);
    }

    // Génère un lot : lot + tickets physiques (PAX-XXXXX)
    public function store(Request $request)
    {
        $rules = [
            'user_id' => 'required|exists:users,id',
            'evenement_id' => 'required|exists:evenement,id',
            'nom' => 'required|string|max:100',
            'quantite' => 'required|integer|min:1|max:1000',
            'commission_pourcentage' => 'nullable|numeric|min:0|max:100',
        ];
        $messages = [
            'user_id.required' => 'Veuillez sélectionner un organisateur.',
            'evenement_id.required' => 'Veuillez sélectionner un événement.',
            'nom.required' => 'Le nom du lot est obligatoire.',
            'quantite.required' => 'La quantité est obligatoire.',
            'quantite.min' => 'La quantité doit être d\'au moins 1.',
            'quantite.max' => 'La quantité ne doit pas dépasser 1000.',
        ];

        $validated = $request->validate($rules, $messages);

        $evenement = Evenement::findOrFail($validated['evenement_id']);

        if ($evenement->user_id !== (int) $validated['user_id']) {
            return back()->withInput()->with('error', 'Cet événement n\'appartient pas à l\'organisateur sélectionné.');
        }

        if ($evenement->evenementPasse()) {
            return back()->withInput()->with('error', 'Cet événement est terminé : impossible d\'y générer des tickets physiques.');
        }

        if (! $evenement->gratuit) {
            $request->validate(
                ['tarif_id' => 'required|exists:tarifs,id'],
                ['tarif_id.required' => 'Veuillez sélectionner un tarif.']
            );
            $tarif = Tarif::where('evenement_id', $evenement->id)->findOrFail($request->tarif_id);
        } else {
            $tarif = $evenement->tarifs()->where('statut', 'actif')->first();
        }

        if (! $tarif) {
            return back()->withInput()->with('error', 'Aucun tarif actif pour cet événement.');
        }

        // Prix du ticket physique = prix du tarif choisi ; commission % facultative (sinon taux événement)
        $commissionSaisie = $validated['commission_pourcentage'] ?? null;
        $commission = $commissionSaisie !== null && $commissionSaisie !== ''
            ? (float) $commissionSaisie
            : null;

        // Les codes uniques sont générés AVANT l'insertion : écrire un
        // placeholder 'TMP' dans la colonne UNIQUE code_unique posait des
        // verrous en conflit et provoquait des deadlocks (1213) dès que deux
        // générations tournaient en parallèle. L'insertion en une seule
        // requête limite la durée des verrous ; un deadlock (1213), un
        // dépassement de verrou (1205) ou une collision de code (1062) fait
        // tout réessayer (codes et numéros régénérés à chaque tentative).
        $lot = null;
        $derniereErreur = null;

        for ($essai = 1; $essai <= 3; $essai++) {
            try {
                $lot = DB::transaction(function () use ($validated, $evenement, $tarif, $commission) {
                    $lot = LotPhysique::create([
                        'user_id' => $validated['user_id'],
                        'evenement_id' => $evenement->id,
                        'tarif_id' => $tarif->id,
                        'commission_pourcentage' => $commission,
                        'nom' => $validated['nom'],
                        'quantite' => $validated['quantite'],
                        'statut' => LotPhysique::STATUT_PAYE, // généré par PaxEvent : considéré comme payé
                        'download_count' => 0,
                    ]);

                    // Le lot compte sur la capacité de l'événement, comme une vente.
                    $verrou = Evenement::whereKey($evenement->id)->lockForUpdate()->firstOrFail();
                    $tarifVerrouille = Tarif::whereKey($tarif->id)->lockForUpdate()->firstOrFail();
                    $verrou->resetCachesCapacite();

                    $quantite = (int) $validated['quantite'];
                    $places = $verrou->placesRestantesPourTarif($tarifVerrouille);

                    if ($places < $quantite) {
                        throw ValidationException::withMessages([
                            'quantite' => "Places insuffisantes pour « {$tarifVerrouille->nom} ». Il ne reste que {$places} place(s).",
                        ]);
                    }

                    if ($tarifVerrouille->quantite_disponible !== null) {
                        $stock = $tarifVerrouille->stockRestant();

                        if ($stock < $quantite) {
                            throw ValidationException::withMessages([
                                'quantite' => "Quantité restante insuffisante pour « {$tarifVerrouille->nom} ». Il n'en reste que {$stock}.",
                            ]);
                        }
                    }

                    $codes = [];
                    $lignes = [];
                    for ($i = 0; $i < $validated['quantite']; $i++) {
                        do {
                            $code = Ticket::genererCodeSecurise();
                        } while (in_array($code, $codes, true));
                        $codes[] = $code;

                        $lignes[] = [
                            'evenement_id' => $evenement->id,
                            'tarif_id' => $tarif->id,
                            'evenement_date_id' => $tarifVerrouille->evenement_date_id,
                            'lot_physique_id' => $lot->id,
                            'source' => 'physique',
                            'compte_capacite' => true,
                            'code_unique' => $code,
                            'qr_signature' => hash_hmac('sha256', Str::random(32), config('app.key') ?? 'fallback'),
                            'email_acheteur' => null,
                            'telephone_acheteur' => null,
                            'nom_acheteur' => null,
                            'nom_tarif' => $tarif->nom,
                            'montant' => (float) $tarif->prix,
                            'montant_reduction' => 0,
                            'quantite' => 1,
                            'statut_paiement' => 'payé',
                            'methode_paiement' => 'especes',
                            'type_paiement' => 'especes',
                            'transaction_id' => 'PHYS-'.strtoupper(Str::random(8)),
                            'utilise' => false,
                            'date_achat' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

                    DB::table('ticket')->insert($lignes);

                    Log::create([
                        'type_operation' => 'lot_physique',
                        'ticket_id' => null,
                        'details' => [
                            'lot_id' => $lot->id,
                            'user_id' => $validated['user_id'],
                            'evenement_id' => $evenement->id,
                            'quantite' => $validated['quantite'],
                            'commission_pourcentage' => $commission,
                        ],
                        'ip' => request()->ip(),
                    ]);

                    return $lot;
                });

                break;
            } catch (QueryException $e) {
                $derniereErreur = $e;
                if (! in_array((int) ($e->errorInfo[1] ?? -1), [1205, 1213, 1062], true)) {
                    throw $e;
                }
                usleep(150_000 * $essai);
            }
        }

        if (! $lot) {
            throw $derniereErreur;
        }

        return redirect()
            ->route('superadmin.tickets-physiques.voir', $lot)
            ->with('success', "Lot « {$lot->nom } » de {$lot->quantite} ticket(s) généré avec succès.");
    }

    // Télécharge la planche PDF d'un lot (côté super admin, sans limite)
    public function telechargerPlanche(LotPhysique $lot)
    {
        $tickets = $lot->ticketsImprimables();

        if ($tickets->isEmpty()) {
            return back()->with('error', 'Aucun ticket valide à imprimer dans ce lot.');
        }

        // Si un template est configuré, génère le PDF avec le template
        if ($lot->aUnTemplate()) {
            $pdf = LotPhysiqueTemplatePdfService::generer($lot, $tickets);
        } else {
            $pdf = LotPhysiquePdfService::generer($lot, $tickets);
        }

        return $pdf->download('Planche-'.str_replace(['/', '\\'], '-', $lot->nom).'.pdf');
    }

    // Télécharge un PDF unique regroupant toutes les planches (côté super admin)
    public function telechargerPlanches()
    {
        $lots = LotPhysique::with('evenement', 'tarif')
            ->where('externe', false)
            ->whereHas('tickets', fn ($q) => $q->where('annule', false))
            ->orderByDesc('created_at')
            ->get();

        if ($lots->isEmpty()) {
            return back()->with('error', 'Aucun lot avec des tickets valides à imprimer.');
        }

        $pdf = LotPhysiquePdfService::genererPlusieurs($lots);

        return $pdf->download('Planches-tickets-physiques.pdf');
    }

    // Détail d'un lot : tickets avec codes et QR
    public function show(LotPhysique $lot)
    {
        if ($lot->horsPlateforme()) {
            return redirect()->route('superadmin.tickets-physiques.template', $lot);
        }

        $lot->load('evenement', 'user', 'tarif');

        $tickets = $lot->tickets()->orderBy('code_unique')->get();

        $qrs = $tickets->mapWithKeys(fn (Ticket $t) => [
            $t->id => QrCodeService::generateDataUri($t->code_unique, 120),
        ]);

        return view('superadmin.lots-physiques.show', compact('lot', 'tickets', 'qrs'));
    }

    // Transmet le lot à l'organisateur (notification + email + note optionnelle)
    public function transmettre(Request $request, LotPhysique $lot)
    {
        if ($lot->estTransmis) {
            return back()->with('error', 'Ce lot a déjà été transmis à l\'organisateur.');
        }

        // Un visuel fourni doit recevoir son QR code avant transmission.
        // Sans visuel, la planche standard (grille de QR codes) est utilisée.
        if ($lot->estUneDemande() && $lot->templatePresent() && ! $lot->aUnTemplate()) {
            return back()->with('error', 'Impossible de transmettre : le QR code doit être positionné sur le template fourni par l\'organisateur.');
        }

        $note = trim((string) $request->input('note'));
        $notifier = $request->boolean('notifier', true);
        $emailDest = trim((string) $request->input('email'));
        if ($emailDest === '') {
            $emailDest = $lot->user?->email;
        }
        if ($notifier && $emailDest !== '' && ! filter_var($emailDest, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'L\'adresse email saisie n\'est pas valide.');
        }

        $corps = "Bonjour {$lot->user?->nom},\n\n"
            ."Un lot de tickets physiques est disponible pour votre événement « {$lot->evenement?->titre} ».\n\n"
            ."Lot : {$lot->nom} ({$lot->quantite} tickets)\n\n"
            .'Connectez-vous à votre espace organisateur, rubrique « Vente physique », pour télécharger la planche de QR codes (3 téléchargements maximum).';
        if ($note !== '') {
            $corps .= "\n\nNote du super admin :\n{$note}";
        }

        $lot->update(['statut' => LotPhysique::STATUT_TRANSMIS, 'transmis_at' => now()]);

        Message::create([
            'user_id' => $lot->user_id,
            'evenement_id' => $lot->evenement_id,
            'nom_complet' => 'PaxEvent',
            'email' => 'contact@paxevent.com',
            'objet' => 'Tickets physiques disponibles',
            'message' => $corps,
            'lu' => false,
        ]);

        if ($notifier) {
            try {
                Mail::to($emailDest)->send(new LotPhysiqueTransmis($lot, $note));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Lot physique - Erreur email transmission : '.$e->getMessage());
            }
        }

        Log::create([
            'type_operation' => 'lot_physique_transmis',
            'ticket_id' => null,
            'details' => ['lot_id' => $lot->id, 'user_id' => $lot->user_id],
            'ip' => request()->ip(),
        ]);

        return back()->with('success', "Le lot « {$lot->nom} » a été transmis à l'organisateur.");
    }

    // Annule un ticket du lot (erreur d'impression, billet perdu…)
    public function annulerTicket(LotPhysique $lot, Ticket $ticket)
    {
        if ($ticket->lot_physique_id !== $lot->id) {
            return back()->with('error', 'Ce ticket n\'appartient pas à ce lot.');
        }

        if ($ticket->annule) {
            return back()->with('error', 'Ce ticket est déjà annulé.');
        }

        if ($ticket->utilise) {
            return back()->with('error', 'Impossible d\'annuler un ticket déjà scanné.');
        }

        $ticket->update(['annule' => true]);

        Log::create([
            'type_operation' => 'lot_physique_annulation',
            'ticket_id' => $ticket->id,
            'details' => ['lot_id' => $lot->id, 'code' => $ticket->code_unique],
            'ip' => request()->ip(),
        ]);

        return back()->with('success', "Le ticket {$ticket->code_unique} a été annulé et ne sera plus scannable.");
    }

    // Action en masse sur plusieurs tickets du lot (annuler ou supprimer)
    public function actionMasse(Request $request, LotPhysique $lot)
    {
        $validated = $request->validate([
            'action' => 'required|in:annuler,supprimer',
            'tickets' => 'required|array|min:1',
            'tickets.*' => 'integer|exists:ticket,id',
        ],
        [
            'action.required' => 'Veuillez sélectionner une action.',
            'action.in' => 'Action invalide.',
            'tickets.required' => 'Veuillez sélectionner au moins un ticket.',
            'tickets.array' => 'Tickets invalides.',
            'tickets.min' => 'Veuillez sélectionner au moins un ticket.',
            'tickets.*.exists' => 'Ticket invalide.',
        ]);

        $tickets = $lot->tickets()
            ->whereIn('id', $validated['tickets'])
            ->get();

        if ($tickets->isEmpty()) {
            return back()->with('error', 'Aucun ticket sélectionné.');
        }

        $traites = 0;
        $ignores = 0;

        DB::transaction(function () use ($tickets, $validated, &$traites, &$ignores, $lot) {
            foreach ($tickets as $ticket) {
                // Un ticket déjà scanné ne peut ni être annulé ni supprimé
                if ($ticket->utilise) {
                    $ignores++;

                    continue;
                }

                if ($validated['action'] === 'annuler') {
                    if ($ticket->annule) {
                        $ignores++;

                        continue;
                    }
                    $ticket->update(['annule' => true]);

                    Log::create([
                        'type_operation' => 'lot_physique_annulation',
                        'ticket_id' => $ticket->id,
                        'details' => ['lot_id' => $lot->id, 'code' => $ticket->code_unique, 'action' => $validated['action']],
                        'ip' => request()->ip(),
                    ]);
                } else {
                    Log::create([
                        'type_operation' => 'lot_physique_ticket_supprime',
                        'ticket_id' => $ticket->id,
                        'details' => ['lot_id' => $lot->id, 'code' => $ticket->code_unique, 'action' => $validated['action']],
                        'ip' => request()->ip(),
                    ]);
                    $ticket->delete();
                }

                $traites++;
            }
        });

        $libelle = $validated['action'] === 'annuler' ? 'annulé' : 'supprimé';
        $message = "{$traites} ticket(s) {$libelle}(s).";
        if ($ignores > 0) {
            $message .= " {$ignores} ticket(s) ignoré(s) (déjà scanné(s) ou déjà traité(s)).";
        }

        return back()->with($traites > 0 ? 'success' : 'error', $message);
    }

    // Supprime un lot (seulement s'il n'a pas été transmis)
    public function destroy(LotPhysique $lot)
    {
        if ($lot->estTransmis) {
            return back()->with('error', 'Un lot transmis ne peut pas être supprimé.');
        }

        DB::transaction(function () use ($lot) {
            $lot->tickets()->delete();
            $lot->delete();
        });

        Log::create([
            'type_operation' => 'lot_physique_supprime',
            'ticket_id' => null,
            'details' => ['lot_id' => $lot->id, 'evenement_id' => $lot->evenement_id],
            'ip' => request()->ip(),
        ]);

        return redirect()
            ->route('superadmin.tickets-physiques')
            ->with('success', 'Lot supprimé.');
    }

    // ─── TEMPLATE : configuration du design physique (superadmin) ───────────

    public function showTemplate(LotPhysique $lot)
    {
        $tickets = $lot->externe ? $lot->codesExternes()->count() : $lot->tickets()->where('annule', false)->count();
        $format = $lot->formatDetails();
        $qrSize = $lot->qr_size ?? $format['qr_defaut'];
        [$defX, $defY] = LotPhysique::qrPositionDefaut($format, (float) $qrSize);
        $qrX = $lot->qr_x ?? $defX;
        $qrY = $lot->qr_y ?? $defY;
        $formats = array_map(fn ($f) => $f['label'], LotPhysique::FORMATS);
        $formats[LotPhysique::FORMAT_CUSTOM] = 'Personnalisé (dimensions sur mesure)';

        return view('superadmin.lots-physiques.template', compact('lot', 'tickets', 'format', 'qrX', 'qrY', 'qrSize', 'formats'))->with('zoom', $lot->template_zoom ?? 100);
    }

    public function saveTemplate(Request $request, LotPhysique $lot)
    {
        $reponse = $this->enregistrerTemplate($request, $lot);

        if (! $request->expectsJson()) {
            return $reponse;
        }

        // Sauvegarde automatique de l'éditeur : réponse JSON au lieu de la redirection
        session()->forget('_old_input');
        if ($erreur = session()->pull('error')) {
            return response()->json(['message' => $erreur], 422);
        }
        if ($erreurs = session()->pull('errors')) {
            return response()->json(['message' => $erreurs->first()], 422);
        }
        session()->forget('success');

        $lot->refresh();

        return response()->json([
            'message' => 'Enregistré',
            'template_url' => $lot->template_path ? $lot->template_url : null,
            'heure' => now()->format('H:i'),
        ]);
    }

    private function enregistrerTemplate(Request $request, LotPhysique $lot)
    {
        if ($erreur = UploadError::pour($request, 'template_image')) {
            return back()->withInput()->withErrors(['template_image' => $erreur]);
        }

        $hasTemplate = $lot->template_path && Storage::disk('public')->exists($lot->template_path);

        $rules = [
            'format' => ['required', 'in:s1,s2,v1,v2,a5,br,custom'],
            'largeur_personnalisee' => 'nullable|numeric|min:20|max:289',
            'hauteur_personnalisee' => 'nullable|numeric|min:20|max:289',
            'qr_x' => 'nullable|numeric|min:0',
            'qr_y' => 'nullable|numeric|min:0',
            'qr_size' => ['nullable', 'numeric', 'min:1', 'max:10000'],
            'supprimer_template' => 'nullable|boolean',
            'template_zoom' => 'nullable|numeric|min:70|max:150',
        ];
        $rules['template_image'] = $request->hasFile('template_image')
            ? ['image', 'mimes:png', 'max:10240']
            : ($hasTemplate ? ['nullable'] : ['required']);

        $validated = $request->validate($rules, [
            'format.required' => 'Veuillez choisir un format.',
            'format.in' => 'Format invalide.',
            'template_image.required' => 'Veuillez importer une image de template.',
            'template_image.image' => 'Le fichier doit être une image.',
            'template_image.mimes' => 'Format accepté : PNG uniquement.',
            'template_image.max' => 'L\'image ne doit pas dépasser 10 Mo.',
            'qr_x.numeric' => 'Position X du QR code invalide.',
            'qr_y.numeric' => 'Position Y du QR code invalide.',
            'qr_size.numeric' => 'Taille du QR code invalide.',
            'qr_size.min' => 'La taille du QR doit être d\'au moins 1 mm.',
            'qr_size.max' => 'La taille du QR ne doit pas dépasser 10000 mm.',
            'template_zoom.numeric' => 'Zoom de l\'image invalide.',
            'template_zoom.min' => 'Le zoom ne peut pas être inférieur à 70 %.',
            'template_zoom.max' => 'Le zoom ne peut pas dépasser 150 %.',
            'largeur_personnalisee.numeric' => 'La largeur personnalisée doit être un nombre.',
            'hauteur_personnalisee.numeric' => 'La hauteur personnalisée doit être un nombre.',
            'largeur_personnalisee.min' => 'La largeur doit être d\'au moins 20 mm (2 cm).',
            'hauteur_personnalisee.min' => 'La hauteur doit être d\'au moins 20 mm (2 cm).',
            'largeur_personnalisee.max' => 'La largeur ne peut pas dépasser 289 mm (feuille A4).',
            'hauteur_personnalisee.max' => 'La hauteur ne peut pas dépasser 289 mm (feuille A4).',
        ]);

        if ($validated['format'] === LotPhysique::FORMAT_CUSTOM) {
            if ($request->filled('largeur_personnalisee')) {
                $request->merge(['largeur_personnalisee' => round((float) $request->input('largeur_personnalisee'), 1)]);
            }
            if ($request->filled('hauteur_personnalisee')) {
                $request->merge(['hauteur_personnalisee' => round((float) $request->input('hauteur_personnalisee'), 1)]);
            }

            $validated = array_merge($validated, $request->validate([
                'largeur_personnalisee' => 'required|numeric|min:20|max:289',
                'hauteur_personnalisee' => 'required|numeric|min:20|max:289',
            ], [
                'largeur_personnalisee.required' => 'Les dimensions du ticket personnalisé n\'ont pas été calculées depuis l\'image. Veuillez réimporter l\'image du ticket.',
                'hauteur_personnalisee.required' => 'Les dimensions du ticket personnalisé n\'ont pas été calculées depuis l\'image. Veuillez réimporter l\'image du ticket.',
                'largeur_personnalisee.numeric' => 'La largeur personnalisée doit être un nombre.',
                'hauteur_personnalisee.numeric' => 'La hauteur personnalisée doit être un nombre.',
                'largeur_personnalisee.min' => 'La largeur doit être d\'au moins 20 mm (2 cm).',
                'hauteur_personnalisee.min' => 'La hauteur doit être d\'au moins 20 mm (2 cm).',
                'largeur_personnalisee.max' => 'La largeur ne peut pas dépasser 289 mm (feuille A4).',
                'hauteur_personnalisee.max' => 'La hauteur ne peut pas dépasser 289 mm (feuille A4).',
            ]));

            $formatDef = LotPhysique::formatPersonnalise((float) $validated['largeur_personnalisee'], (float) $validated['hauteur_personnalisee']);
            if ($formatDef === null) {
                return back()->withInput()->with('error', 'Dimensions personnalisées invalides.');
            }
            if (! LotPhysique::tientSurA4((float) $validated['largeur_personnalisee'], (float) $validated['hauteur_personnalisee'])) {
                return back()->withInput()->with('error', 'Ce ticket est plus grand qu\'une feuille A4 (28,9 × 20,2 cm au maximum, marges comprises). Vérifiez la largeur et la hauteur saisies.');
            }
        } else {
            $formatDef = LotPhysique::FORMATS[$validated['format']];
        }

        // Suppression du template demandée (croix ✕)
        if ($request->boolean('supprimer_template')) {
            if ($lot->template_path && Storage::disk('public')->exists($lot->template_path)) {
                Storage::disk('public')->delete($lot->template_path);
            }
            $lot->template_path = null;
        } elseif ($request->hasFile('template_image')) {
            if ($lot->template_path && Storage::disk('public')->exists($lot->template_path)) {
                Storage::disk('public')->delete($lot->template_path);
            }

            $file = $request->file('template_image');
            $filename = 'lot-templates/'.$lot->id.'_'.time().'.'.$file->getClientOriginalExtension();
            $file->storeAs('', $filename, 'public');
            $lot->template_path = $filename;
        }

        // QR code : garde les valeurs du lot si le format n'a pas changé, sinon défauts du format
        $qrSize = array_key_exists('qr_size', $validated) && $validated['qr_size'] !== null ? round((float) $validated['qr_size'], 1) : ($lot->qr_size ?? $formatDef['qr_defaut']);
        $qrX = array_key_exists('qr_x', $validated) && $validated['qr_x'] !== null ? round((float) $validated['qr_x'], 1) : ($lot->qr_x ?? LotPhysique::qrPositionDefaut($formatDef, (float) $qrSize)[0]);
        $qrY = array_key_exists('qr_y', $validated) && $validated['qr_y'] !== null ? round((float) $validated['qr_y'], 1) : ($lot->qr_y ?? LotPhysique::qrPositionDefaut($formatDef, (float) $qrSize)[1]);
        // Bracelet : la zone QR a une taille fixe, le QR aussi
        if (! empty($formatDef['zone_fixe'])) {
            $qrSize = (float) $formatDef['qr_defaut'];
        }
        $zoom = isset($validated['template_zoom']) ? (int) $validated['template_zoom'] : ($lot->template_zoom ?? 100);

        $lot->update([
            'format' => $validated['format'],
            'largeur_personnalisee' => $validated['format'] === LotPhysique::FORMAT_CUSTOM ? round((float) $validated['largeur_personnalisee'], 1) : null,
            'hauteur_personnalisee' => $validated['format'] === LotPhysique::FORMAT_CUSTOM ? round((float) $validated['hauteur_personnalisee'], 1) : null,
            'qr_x' => $qrX,
            'qr_y' => $qrY,
            'qr_size' => $qrSize,
            'template_zoom' => $zoom,
            // Lot « demande » : le template est reçu et le QR positionné, la planche peut être transmise
            'statut' => $lot->estUneDemande() && $lot->statut === LotPhysique::STATUT_PAYE
                ? LotPhysique::STATUT_PRET
                : $lot->statut,
        ]);

        return back()->with('success', 'Template enregistré. Le prochain téléchargement utilisera ce design.');
    }

    public function previewTemplate(LotPhysique $lot)
    {
        $ticket = $lot->ticketsImprimables()->first();

        // Sans ticket valide, on compose l'aperçu sur un code d'exemple
        if (! $ticket) {
            $ticket = new Ticket;
            $ticket->code_unique = 'PAX-XXXXX';
        }

        try {
            return LotPhysiqueTemplatePdfService::apercuTicket($lot, $ticket);
        } catch (\Throwable $e) {
            FacadesLog::error('Aperçu template lot physique échoué : '.$e->getMessage());

            abort(500, 'Erreur lors de la génération de l\'aperçu.');
        }
    }
}
