<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evenement;
use App\Models\LotPhysique;
use App\Models\Tarif;
use App\Models\Ticket;
use App\Services\CommissionPhysique;
use App\Services\TicketStatisticsService;
use App\Services\LotAutoService;
use App\Services\PaymentMonitoringService;
use App\Services\LotPhysiquePdfService;
use App\Services\LotPhysiqueTemplatePdfService;
use App\Services\ReservationLotPhysiqueService;
use App\Support\PerPage;
use App\Support\UploadError;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log as FacadesLog;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LotPhysiqueController extends Controller
{
    // Page « Vente physique » de l'organisateur avec mini-dashboard
    public function index(TicketStatisticsService $ticketStatistics)
    {
        $user = Auth::user();
        $evenementIds = $user->evenements()->pluck('id');

        $lots = LotPhysique::with('evenement', 'tarif')
            ->withCount(['tickets as nb_tickets'])
            ->withCount(['tickets as nb_annules' => fn ($q) => $q->where('annule', true)])
            ->withCount(['tickets as nb_scannes' => fn ($q) => $q->where('utilise', true)])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve());

        $ticketsPhysiques = Ticket::whereIn('evenement_id', $evenementIds)
            ->whereNotNull('lot_physique_id')
            ->where('statut_paiement', 'payé');

        $statsTicketsPhysiques = $ticketStatistics->physiques($ticketsPhysiques);
        $nbTickets = $statsTicketsPhysiques['total'];
        $nbAnnules = $statsTicketsPhysiques['annules'];
        $nbScannes = $statsTicketsPhysiques['scannes'];

        // Statistiques des tickets physiques valides (hors annulés) :
        // valeur, commission attendue (guichet) et commission déjà réglée (QR codes/demandes)
        $physique = $user->statsPhysiques();

        return view('admin.lots-physiques.index', [
            'lots' => $lots,
            'nbTickets' => $nbTickets,
            'nbAnnules' => $nbAnnules,
            'nbScannes' => $nbScannes,
            'recettesPhysiques' => $physique['valeur'],
            'commissionTotale' => $physique['commissionTotale'],
        ]);
    }

    // Pleine page en étapes : générer soi-même ses tickets (QR posés automatiquement)
    public function generer()
    {
        return $this->assistant('generer');
    }

    // Pleine page en étapes : demander ses tickets à l'équipe PaxEvent (template fourni)
    public function demander()
    {
        return $this->assistant('demander');
    }

    private function assistant(string $mode)
    {
        $user = Auth::user();

        return view('admin.lots-physiques.assistant', [
            'mode' => $mode,
            'evenementsAuto' => $this->evenementsAuto($user),
            'tauxCommission' => $user->commission_physique !== null
                ? (float) $user->commission_physique
                : \App\Models\LotPhysique::TAUX_FIXE,
            'emailDefaut' => $user->email,
        ]);
    }

    // Événements éligibles à l'auto-génération (à venir, avec au moins un tarif actif)
    private function evenementsAuto($user)
    {
        // À venir ou en cours (même règle que la vente : 22 h après le début de la dernière session)
        return $user->evenements()
            ->ouvertsAuxActions()
            ->orderBy('date_event')
            ->with('tarifs')
            ->get()
            ->filter(fn ($e) => $e->tarifs->contains(fn ($t) => $t->statut === 'actif'))
            ->values()
            ->map(function ($evenement) use ($user) {
                $actifs = $evenement->tarifs->where('statut', 'actif')->values();

                return [
                    'id' => $evenement->id,
                    'titre' => $evenement->titre,
                    'capacite' => (int) $evenement->capacite,
                    'nouvelle_regle' => $evenement->commissionNouvelleRegle(),
                    'deja_generes' => $evenement->commissionNouvelleRegle() ? \App\Services\CommissionPhysique::dejaGeneres($evenement->id) : 0,
                    'taux' => $user->commission_physique !== null
                        ? (float) $user->commission_physique
                        : \App\Services\CommissionPhysique::tauxInitial($evenement),
                    'date_event' => optional($evenement->date_event)->format('d/m/Y'),
                    'gratuit' => (bool) $evenement->gratuit,
                    'tarifs' => $actifs->map(fn ($t) => [
                        'id' => $t->id,
                        'nom' => $t->nom,
                        'prix' => (float) $t->prix,
                    ])->values()->all(),
                ];
            });
    }

    // Crée la commande (lots en attente de paiement) puis redirige vers le checkout FedaPay.
    // AUCUN ticket n'est créé ici : ils ne le seront qu'après vérification du paiement.
    public function commander(Request $request, PaymentMonitoringService $paymentMonitoring)
    {
        $user = Auth::user();

        $data = $request->validate([
            'evenement_id' => 'required|integer',
            'quantites' => 'required|array|min:1',
            'quantites.*' => 'integer|min:0|max:2000',
            'email_reception' => 'nullable|email:filter|max:191',
            'avec_impression' => 'nullable|boolean',
        ], [
            'email_reception.email' => 'L\'email de réception doit être une adresse valide, sans accent ni espace.',
            'quantites.*.max' => 'Maximum 2000 tickets par tarif.',
            'quantites.*.min' => 'Quantité invalide.',
            'quantites.*.required' => 'La quantité est obligatoire.',
            'quantites.required' => 'Veuillez indiquer au moins une quantité.',
            'evenement_id.required' => 'Veuillez sélectionner un événement.',
            'evenement_id.integer' => 'Événement invalide.',

        ]);

        $evenement = Evenement::where('user_id', $user->id)->find($data['evenement_id']);
        if (! $evenement || $evenement->evenementPasse()) {
            return back()->with('error', 'Événement introuvable ou déjà passé.');
        }

        $lignes = [];
        foreach ($data['quantites'] as $tarifId => $qte) {
            $qte = (int) $qte;
            if ($qte <= 0) {
                continue;
            }
            $tarif = $evenement->tarifs()->where('statut', 'actif')->where('id', $tarifId)->first();
            if (! $tarif) {
                return back()->with('error', 'Un tarif sélectionné n\'est plus disponible.');
            }
            $lignes[] = ['tarif' => $tarif, 'quantite' => $qte];
        }

        if (empty($lignes)) {
            return back()->with('error', 'Indiquez au moins une quantité.');
        }

        // Purge des commandes abandonnées (> 24 h sans transaction FedaPay) :
        // les places réservées sont rendues immédiatement.
        $abandonnes = LotPhysique::where('statut', 'en_attente_paiement')
            ->whereNull('fedapay_transaction_id')
            ->where('created_at', '<', now()->subDay())
            ->get();

        if ($abandonnes->isNotEmpty()) {
            app(ReservationLotPhysiqueService::class)->liberer($abandonnes);
            LotPhysique::whereIn('id', $abandonnes->pluck('id'))->delete();
        }

        $reference = 'LOTAUTO-'.strtoupper(Str::random(10));
        $emailReception = trim($data['email_reception'] ?? '') !== '' ? $data['email_reception'] : $user->email;
        // Génération en autonomie : l'organisateur imprime lui-même ses planches.
        // L'option d'impression payante est réservée à la demande auprès de l'équipe.
        $avecImpression = false;

        $nouvelleRegle = $evenement->commissionNouvelleRegle();
        $aOverride = $user->commission_physique !== null;
        $tauxHistorique = $aOverride ? (float) $user->commission_physique : CommissionPhysique::tauxInitial($evenement);
        $dejaGeneres = $nouvelleRegle ? CommissionPhysique::dejaGeneres($evenement->id) : 0;
        $formatAuto = LotPhysique::FORMATS['s1'];

        DB::transaction(function () use ($lignes, $evenement, $user, $reference, $emailReception, $tauxHistorique, $nouvelleRegle, $formatAuto, $avecImpression, &$dejaGeneres) {
            $lots = collect();

            foreach ($lignes as $ligne) {
                $prixUnitaire = (float) $ligne['tarif']->prix;
                if ($nouvelleRegle) {
                    $calcul = CommissionPhysique::pourLot($dejaGeneres, (int) $ligne['quantite'], $prixUnitaire);
                    $dejaGeneres += (int) $ligne['quantite'];
                } else {
                    $calcul = [
                        'montant' => round($prixUnitaire * ($tauxHistorique / 100) * $ligne['quantite'], 2),
                        'taux_effectif' => $tauxHistorique,
                        'tranches' => null,
                    ];
                }

                $lots->push(LotPhysique::create([
                    'user_id' => $user->id,
                    'evenement_id' => $evenement->id,
                    'tarif_id' => $ligne['tarif']->id,
                    'commission_pourcentage' => $calcul['taux_effectif'],
                    'commission_tranches' => $calcul['tranches'],
                    'commission_capacite_reference' => $evenement->capacite,
                    'commission_provisoire' => false,
                    'format' => 's1',
                    'nom' => mb_substr('QR Auto - '.$ligne['tarif']->nom, 0, 100),
                    'quantite' => $ligne['quantite'],
                    'statut' => LotPhysique::STATUT_ATTENTE_PAIEMENT,
                    'auto_genere' => true,
                    'montant_commission' => $calcul['montant'],
                    'montant_impression' => $avecImpression
                        ? CommissionPhysique::coutImpression('s1', $formatAuto, (int) $ligne['quantite'])
                        : 0,
                    'email_reception' => $emailReception,
                    'reference_paiement' => $reference,
                ]));
            }

            app(ReservationLotPhysiqueService::class)->reserver($evenement, $lots);
        });

        $total = CommissionPhysique::totalPaiement(LotPhysique::where('reference_paiement', $reference)->get());

        if ($total > 0) {
            $paymentMonitoring->record(
                'paiement_initie',
                [
                    'reference' => $reference,
                    'event_id' => $evenement->id,
                    'lot_count' => count($lignes),
                    'ticket_count' => collect($lignes)->sum('quantite'),
                    'amount' => $total,
                    'currency' => 'XOF',
                    'source' => 'lot_physique',
                    'payment_status' => 'en_attente_paiement',
                    'actor_id' => $user->id,
                ],
                $request,
            );
        }

        // Événement gratuit ou tarifs à 0 F : rien à payer, génération immédiate
        if ($total <= 0) {
            $lots = LotPhysique::where('reference_paiement', $reference)->get();
            LotAutoService::confirmerLots($lots, 'GRATUIT-'.$reference);
            LotAutoService::notifierPaiementAccepte($lots);

            return redirect()->route('admin.lots-physiques.index')
                ->with('qr_succes', LotAutoService::donneesResultat($reference));
        }

        return redirect()->route('admin.lots-physiques.checkout', $reference);
    }

    // Checkout FedaPay de la commande (récap + bouton payer)
    // Commun aux deux parcours : commande « Générer mes QR codes » et demande au super admin.
    public function checkout(string $reference)
    {
        $lots = LotPhysique::with('tarif')
            ->where('reference_paiement', $reference)
            ->where('user_id', Auth::id())
            ->get();

        if ($lots->isEmpty()) {
            return redirect()->route('admin.lots-physiques.index')
                ->with('error', 'Commande introuvable.');
        }

        $premier = $lots->first();

        if ($premier->statut !== LotPhysique::STATUT_ATTENTE_PAIEMENT) {
            // Demande déjà payée : le super admin prend en charge la génération
            if ($premier->estUneDemande()) {
                return redirect()->route('admin.lots-physiques.index')
                    ->with('success', 'Cette demande est déjà payée. Le super admin génère vos QR codes et vous les transmettra.');
            }

            return redirect()->route('admin.lots-physiques.index')
                ->with('success', 'Cette commande a déjà été payée. Vos planches sont disponibles ci-dessous.');
        }

        $total = CommissionPhysique::totalPaiement($lots);
        $publicKey = app(\App\Services\FedapayService::class)->getPublicKey();
        $sandbox = app(\App\Services\FedapayService::class)->isSandbox();
        $estDemande = $premier->estUneDemande();
        $evenement = $premier->evenement;
        $imageUrl = $premier->template_path ? $premier->template_url : null;
        $evenementTitre = $evenement?->titre ?? 'Votre événement';
        $nombreBillets = (int) $lots->sum('quantite');
        $dateLieu = trim(implode(' · ', array_filter([
            $evenement?->date_event?->isoFormat('dddd D MMMM YYYY'),
            $evenement?->date_event?->format('H:i'),
            $evenement?->lieu,
        ])));

        return view('admin.lots-physiques.paiement', compact(
            'lots', 'total', 'reference', 'publicKey', 'sandbox', 'estDemande',
            'imageUrl', 'evenementTitre', 'nombreBillets', 'dateLieu'
        ));
    }

    // Télécharge la planche de QR codes (3 téléchargements max, lot transmis requis)
    public function download(LotPhysique $lot)
    {
        if ($lot->user_id !== Auth::id()) {
            abort(403);
        }

        if (! $lot->estTransmis) {
            return back()->with('error', 'Ce lot n\'a pas encore été transmis par le super admin.');
        }

        $max = config('app.max_downloads');

        if ($lot->download_count >= $max) {
            return back()->with('error', 'Limite de téléchargements atteinte ('.$max.' maximum). Contactez le support si nécessaire.');
        }

        $tickets = $lot->tickets()->where('annule', false)->orderBy('code_unique')->get();

        if ($tickets->isEmpty()) {
            return back()->with('error', 'Aucun ticket valide à imprimer dans ce lot.');
        }

        // Si un template est configuré, génère le PDF avec le template
        if ($lot->aUnTemplate()) {
            $pdf = LotPhysiqueTemplatePdfService::generer($lot, $tickets);
        } else {
            $pdf = LotPhysiquePdfService::generer($lot, $tickets);
        }

        $lot->increment('download_count');

        // « / » et « \\ » sont interdits dans un nom de fichier téléchargé
        $nomFichier = str_replace(['/', '\\'], '-', 'Planche-'.$lot->nom.'-'.$lot->evenement?->titre);

        return $pdf->download($nomFichier.'.pdf');
    }

    // Supprime un lot de tickets physiques et ses tickets (jamais si des tickets ont été scannés)
    public function destroy(LotPhysique $lot): RedirectResponse
    {
        if ($lot->user_id !== Auth::id()) {
            abort(403);
        }

        // Lot « demande » déjà payé : la suppression relève du super admin (commission réglée)
        if ($lot->estUneDemande() && $lot->statut !== LotPhysique::STATUT_ATTENTE_PAIEMENT) {
            return redirect()->route('admin.lots-physiques.index')
                ->with('error', 'Cette demande est payée : elle ne peut plus être supprimée. Contactez le support PaxEvent si nécessaire.');
        }

        $nbScannes = $lot->tickets()->where('utilise', true)->count();
        if ($nbScannes > 0) {
            return redirect()->route('admin.lots-physiques.index')
                ->with('error', 'Impossible de supprimer ce lot : des tickets ont déjà été scannés à l\'entrée.');
        }

        DB::transaction(function () use ($lot) {
            Ticket::where('lot_physique_id', $lot->id)->delete();
            $lot->delete();
        });

        return redirect()->route('admin.lots-physiques.index')
            ->with('success', 'Lot supprimé.');
    }

    // ─── TEMPLATE : configuration du design physique ────────────────────────

    // Page step 2 : upload du template image + positionnement du QR code
    public function showTemplate(LotPhysique $lot)
    {
        if ($lot->user_id !== Auth::id()) {
            abort(403);
        }

        if ($lot->estUneDemande()) {
            return redirect()->route('admin.lots-physiques.index')
                ->with('error', 'Le QR code de ce lot est positionné par l\'équipe PaxEvent.');
        }

        $tickets = $lot->tickets()->where('annule', false)->count();
        $format = $lot->formatDetails();
        $qrSize = $lot->qr_size ?? $format['qr_defaut'];
        [$defX, $defY] = LotPhysique::qrPositionDefaut($format, (float) $qrSize);
        $qrX = $lot->qr_x ?? $defX;
        $qrY = $lot->qr_y ?? $defY;
        $formats = array_map(fn ($f) => $f['label'], LotPhysique::FORMATS);
        $formats[LotPhysique::FORMAT_CUSTOM] = 'Personnalisé (dimensions sur mesure)';

        return view('admin.lots-physiques.template', compact('lot', 'tickets', 'format', 'qrX', 'qrY', 'qrSize', 'formats'))->with('zoom', $lot->template_zoom ?? 100);
    }

    // Sauvegarde du template image + coordonnées QR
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
        if ($lot->user_id !== Auth::id()) {
            abort(403);
        }

        if ($lot->estUneDemande()) {
            return back()->with('error', 'Le QR code de ce lot est positionné par l\'équipe PaxEvent.');
        }

        if ($erreur = UploadError::pour($request, 'template_image')) {
            return back()->withInput()->withErrors(['template_image' => $erreur]);
        }

        if ($request->hasFile('template_image')) {
            $fichier = $request->file('template_image');
            if (strtolower($fichier->getClientOriginalExtension()) !== 'png'
                || $fichier->getMimeType() !== 'image/png'
                || $fichier->getSize() > LotPhysique::TAILLE_MAX_TEMPLATE_OCTETS) {
                return back()->withInput()->withErrors(['template_image' => 'Image invalide : PNG uniquement, 10 Mo maximum.']);
            }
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
            ? ['image', 'mimes:png', 'max:'.LotPhysique::TAILLE_MAX_TEMPLATE_KO]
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
        ]);

        return back()->with('success', 'Template enregistré. Vous pouvez maintenant télécharger votre planche.');
    }

    // Aperçu PDF d'un ticket composité (template + QR)
    public function previewTemplate(LotPhysique $lot)
    {
        if ($lot->user_id !== Auth::id()) {
            abort(403);
        }

        if ($lot->estUneDemande()) {
            abort(403);
        }

        $ticket = $lot->tickets()->where('annule', false)->first();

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
