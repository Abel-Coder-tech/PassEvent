<?php

namespace App\Http\Controllers;

use App\Jobs\SendTicketEmailJob;
use App\Mail\TicketEmail;
use App\Models\Evenement;
use App\Models\Log;
use App\Models\Tarif;
use App\Models\Ticket;
use App\Services\PaiementMapper;
use App\Services\QrCodeService;
use App\Services\TicketStatisticsService;
use App\Services\TicketPdfService;
use App\Support\PerPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class TicketController extends Controller
{
    // Liste les tickets de l'organisateur avec filtres et statistiques
    public function index(Request $request, TicketStatisticsService $statistics)
    {
        $filtres = $this->filtres($request);
        $evenementsIds = $filtres['evenementsIds'];

        $query = Ticket::with('evenement.dates', 'tarif')->whereIn('evenement_id', $evenementsIds);
        $this->appliquerFiltres($query, $filtres);

        $tickets = $query->orderBy('date_achat', 'desc')->paginate(PerPage::resolve());

        // Statistiques par catégorie de ticket (mêmes filtres)
        $statsQuery = Ticket::whereIn('evenement_id', $evenementsIds);
        $this->appliquerFiltres($statsQuery, $filtres);

        $ticketStats = $statistics->organisateur($statsQuery);
        $totalTickets = $ticketStats['total_tickets'];
        $valides = $ticketStats['valides'];
        $scannes = $ticketStats['scannes'];
        $etudiants = $ticketStats['etudiants'];
        $annules = $ticketStats['annules'];
        $transactionsReussies = $ticketStats['transactions_reussies'];
        $transactionsEchouees = $ticketStats['transactions_echouees'];
        $transactionsTentees = $transactionsReussies + $transactionsEchouees;
        $tauxReussite = $transactionsTentees > 0 ? round($transactionsReussies / $transactionsTentees * 100, 1) : 0;

        // Alertes : transactions bloquées ou anormales
        $alertes = $this->detecterAlertes($evenementsIds, $statistics);

        return view('tickets.index', compact(
            'tickets', 'totalTickets', 'valides', 'scannes', 'etudiants', 'annules',
            'transactionsReussies', 'transactionsEchouees', 'tauxReussite', 'alertes', 'filtres'
        ));
    }

    // Exporte les tickets filtrés en CSV
    public function exportCsv(Request $request)
    {
        $filtres = $this->filtres($request);
        $evenementsIds = $filtres['evenementsIds'];

        $query = Ticket::with('evenement')->whereIn('evenement_id', $evenementsIds);
        $this->appliquerFiltres($query, $filtres);

        $tickets = $query->orderBy('date_achat', 'desc')->get();

        $filename = 'tickets-'.date('Y-m-d-Hi').'.csv';

        return response()->streamDownload(function () use ($tickets) {
            $out = fopen('php://output', 'w');

            // BOM UTF-8 pour Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Reference', 'Participant', 'WhatsApp', 'N transaction', 'Email', 'Evenement',
                'Tarif', 'Montant (FCFA)', 'Statut', 'Moyen de paiement',
                'Operateur', 'Transaction ID', 'Date achat',
            ], ';', '"', '\\');

            foreach ($tickets as $ticket) {
                $dateAchat = $ticket->date_achat ?? $ticket->created_at;

                fputcsv($out, [
                    $this->neutraliserCelluleCsv($ticket->code_unique),
                    $this->neutraliserCelluleCsv($ticket->nom_acheteur),
                    $this->neutraliserCelluleCsv($ticket->whatsapp_acheteur ?? $ticket->telephone_acheteur ?? '-'),
                    $this->neutraliserCelluleCsv($ticket->telephone_paiement ?? $ticket->telephone_acheteur ?? '-'),
                    $this->neutraliserCelluleCsv($ticket->email_acheteur),
                    $this->neutraliserCelluleCsv($ticket->evenement?->titre ?? '-'),
                    $this->neutraliserCelluleCsv($ticket->nom_tarif ?? '-'),
                    number_format((float) $ticket->montant, 0, ',', ' '),
                    $this->neutraliserCelluleCsv($ticket->statut_paiement),
                    PaiementMapper::moyenLabel(PaiementMapper::moyenPaiement($ticket->methode_paiement)),
                    PaiementMapper::operateurLabel(PaiementMapper::operateur($ticket->methode_paiement)),
                    $this->neutraliserCelluleCsv($ticket->transaction_id),
                    "\t".$this->neutraliserCelluleCsv($dateAchat?->format('d/m/Y H:i') ?? '-'),
                ], ';', '"', '\\');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Extrait les paramètres de filtre communs (recherche, période, opérateur, statut)
    private function filtres(Request $request): array
    {
        $user = $request->user();
        $evenementsIds = Evenement::where('user_id', $user->id)->pluck('id');

        $search = trim((string) $request->input('q'));
        $periode = in_array($request->input('periode'), ['7', '30', '90', 'annee', 'tout'], true)
            ? $request->input('periode')
            : 'tout';
        $operateur = $request->input('operateur');
        $statut = $request->input('statut');

        return compact('evenementsIds', 'search', 'periode', 'operateur', 'statut');
    }

    // Applique les filtres sur une requête (liste ou stats)
    private function appliquerFiltres(Builder $query, array $filtres): void
    {
        if ($filtres['search'] !== '') {
            $s = $filtres['search'];
            $query->where(function (Builder $sub) use ($s) {
                $sub->where('nom_acheteur', 'like', '%'.$s.'%')
                    ->orWhere('telephone_acheteur', 'like', '%'.$s.'%')
                    ->orWhere('whatsapp_acheteur', 'like', '%'.$s.'%')
                    ->orWhere('email_acheteur', 'like', '%'.$s.'%')
                    ->orWhere('code_unique', 'like', '%'.$s.'%');
            });
        }

        if ($filtres['periode'] !== 'tout') {
            $query->where('date_achat', '>=', match ($filtres['periode']) {
                '7' => now()->subDays(7),
                '30' => now()->subDays(30),
                '90' => now()->subDays(90),
                'annee' => now()->subYear(),
            });
        }

        if ($filtres['operateur']) {
            $query->where(function (Builder $sub) use ($filtres) {
                // Groupe générique mobile money (tout sauf espèces/carte)
                if ($filtres['operateur'] === 'mobile_money') {
                    $sub->where('type_paiement', 'mobile_money');
                } elseif ($filtres['operateur'] === 'especes') {
                    $sub->whereIn('methode_paiement', ['cash', 'especes']);
                } elseif ($filtres['operateur'] === 'bancaire') {
                    $sub->where('type_paiement', 'bancaire');
                } else {
                    $sub->where('methode_paiement', $filtres['operateur'])
                        ->orWhere('methode_paiement', 'like', '%'.$filtres['operateur'].'%');
                }
            });
        }

        if ($filtres['statut']) {
            $query->where('statut_paiement', $filtres['statut']);
        }
    }

    // Détecte les transactions bloquées ou anormales pour l'organisateur
    private function detecterAlertes(iterable $evenementsIds, TicketStatisticsService $statistics): array
    {
        $alertes = [];
        $stats = $statistics->alertes($evenementsIds);

        // 1. Transactions en attente depuis trop longtemps (bloquées)
        $enAttente = $stats['en_attente'];
        if ($enAttente > 0) {
            $alertes[] = [
                'type' => 'warning',
                'titre' => $enAttente.' transaction(s) en attente depuis plus de 30 min',
                'message' => 'Certains paiements FedaPay semblent bloqués. Vérifiez qu\'ils ont bien été confirmés, ou réessayez avec le client.',
            ];
        }

        // 2. Tickets payés sans référence de transaction FedaPay (ventes manuelles exceptées)
        $sansTransaction = $stats['sans_transaction'];
        if ($sansTransaction > 0) {
            $alertes[] = [
                'type' => 'danger',
                'titre' => $sansTransaction.' ticket(s) payé(s) sans référence de transaction',
                'message' => 'Ces tickets sont payés mais ne sont rattachés à aucune transaction FedaPay. Ils pourraient résulter d\'une vente manuelle non tracée.',
            ];
        }

        // 3. Forte proportion d'échecs récents (7 derniers jours)
        $reussies = $stats['reussies'];
        $echouees = $stats['echouees'];
        $total = $reussies + $echouees;
        if ($total >= 5 && $echouees / $total > 0.4) {
            $alertes[] = [
                'type' => 'warning',
                'titre' => 'Taux d\'échec élevé sur les 7 derniers jours ('.round($echouees / $total * 100).' %)',
                'message' => 'Plus de 40 % des paiements récents ont échoué. Un opérateur est peut-être en panne : contactez le support ou vérifiez FedaPay.',
            ];
        }

        return $alertes;
    }

    // Détails d'un ticket avec historique de logs
    public function show(int $id)
    {
        $ticket = Ticket::with('evenement.dates', 'tarif', 'notifications')->findOrFail($id);
        $this->authoriserOrganisateur($ticket); // Contrôle de propriété
        // use two-argument where to avoid argument mismatch
        $logs = Log::where('ticket_id', $id)->orderBy('created_at', 'desc')->get(); // Historique complet

        return view('tickets.show', compact('ticket', 'logs'));
    }

    // Télécharge le PDF du ticket avec QR code
    public function downloadPdf(int $id)
    {
        $ticket = Ticket::with('evenement.dates', 'tarif')->findOrFail($id);
        $this->authoriserOrganisateur($ticket); // Contrôle de propriété

        if (! $ticket->estDelivrable()) {
            return back()->with('error', __('Le billet n\'est pas disponible tant que le paiement n\'est pas confirmé.'));
        }

        $max = config('app.max_downloads');

        if ($ticket->download_count >= $max) {
            return back()->with('error', __('Limite de téléchargements atteinte (:max maximum).', ['max' => $max])); // Anti-abus
        }

        $qrCodeDataUri = QrCodeService::generateDataUri($ticket->code_unique, 170, 'H');
        $logoDataUri = Ticket::logoVioletDataUri();

        $pdf = TicketPdfService::generer($ticket, $qrCodeDataUri, $logoDataUri);

        $this->incrementerTelechargement($ticket); // Incrémente le compteur (sans toucher updated_at)

        $reste = $max - $ticket->download_count;
        if ($reste === 1) {
            session()->flash('warning', "Attention : il ne vous reste plus qu'1 téléchargement sur les {$max} autorisés.");
        }

        $filename = 'PaxEvent-'.$ticket->code_unique.'.pdf';

        return $pdf->download($filename);
    }

    // Télécharge le ticket (avec vérification de paiement)
    public function downloadTicket(int $id)
    {
        $ticket = Ticket::with('evenement.dates', 'tarif')->findOrFail($id);

        if (! $ticket->estDelivrable()) {
            return back()->with('error', __('Le ticket n\'est pas disponible tant que le paiement n\'est pas confirmé.')); // Paiement requis
        }

        $max = config('app.max_downloads');

        if ($ticket->download_count >= $max) {
            return back()->with('error', __('Limite de téléchargements atteinte (:max maximum).', ['max' => $max]));
        }

        $qrCodeDataUri = QrCodeService::generateDataUri($ticket->code_unique, 170, 'H');
        $logoDataUri = Ticket::logoVioletDataUri();

        $pdf = TicketPdfService::generer($ticket, $qrCodeDataUri, $logoDataUri);

        $this->incrementerTelechargement($ticket); // Incrémente le compteur (sans toucher updated_at)

        $reste = $max - $ticket->download_count;
        if ($reste === 1) {
            session()->flash('warning', "Attention : il ne vous reste plus qu'1 téléchargement sur les {$max} autorisés.");
        }

        $filename = 'PaxEvent-'.$ticket->code_unique.'.pdf';

        return $pdf->download($filename);
    }

    // Télécharge tous les tickets d'une même commande (même transaction_id) en un seul ZIP
    public function downloadAll(int $ticketId)
    {
        $ticket = Ticket::with('evenement.dates', 'tarif')->findOrFail($ticketId);

        if (! $ticket->estDelivrable()) {
            return back()->with('error', __('Le ticket n\'est pas disponible tant que le paiement n\'est pas confirmé.'));
        }

        $groupTickets = Ticket::with('evenement.dates', 'tarif')
            ->where('transaction_id', $ticket->transaction_id)
            ->delivrables()
            ->get();

        if ($groupTickets->isEmpty()) {
            abort(404);
        }

        $max = config('app.max_downloads');

        if ($groupTickets->contains(fn($gt) => $gt->download_count >= $max)) {
            return back()->with('error', __('Limite de téléchargements atteinte (:max maximum par billet).', ['max' => $max]));
        }

        $zip = new \ZipArchive();
        $zipName = tempnam(sys_get_temp_dir(), 'pax').'.zip';

        if ($zip->open($zipName, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Impossible de créer l\'archive.');
        }

        // Données communes à l'événement calculées une seule fois (image, favicon, logo)
        $shared = TicketPdfService::sharedForTicket($groupTickets->first());

        foreach ($groupTickets as $t) {
            $qrCodeDataUri = QrCodeService::generateDataUri($t->code_unique, 170, 'H');
            $pdfBytes = TicketPdfService::renduTicket($t, $qrCodeDataUri, $shared);
            $zip->addFromString('PaxEvent-'.$t->code_unique.'.pdf', $pdfBytes);
        }

        $zip->close();

        foreach ($groupTickets as $gt) {
            $this->incrementerTelechargement($gt); // Sans toucher updated_at pour garder le cache PDF valide
        }

        $evenementTitre = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '-', ($ticket->evenement->titre ?? 'tickets'));
        $response = response()->download($zipName, 'PaxEvent-'.$evenementTitre.'.zip')->deleteFileAfterSend(true);

        return $response;
    }

    // Page de récupération de ticket par le public
    public function recuperer()
    {
        return view('site.recuperer');
    }

    // Recherche de tickets par ID de transaction, puis renvoi à l'email de récupération.
    // L'email n'est plus une clé de recherche : c'est le destinataire des billets
    // (celui utilisé à l'achat ou n'importe quelle autre adresse valide).
    public function rechercher(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required|string|max:255',
            'telephone' => 'required|string|max:30',
            'email' => 'required|email:filter',
        ], [
            'transaction_id.required' => __('L\'ID de transaction est requis.'),
            'transaction_id.string' => __('L\'ID de transaction doit être une chaîne de caractères.'),
            'transaction_id.max' => __('L\'ID de transaction ne peut pas dépasser 255 caractères.'),
            'telephone.required' => __('Le numéro de téléphone utilisé lors de l\'achat est requis.'),
            'email.required' => __('L\'email où recevoir vos billets est requis.'),
            'email.email' => __('L\'email doit être une adresse email valide.'),
        ]);

        $transactionId = trim((string) $request->transaction_id);
        $emailRecuperation = trim((string) $request->email);
        $champs = $request->only('transaction_id', 'telephone', 'email');

        // L'acheteur peut recevoir ses billets sur une AUTRE adresse (email ou
        // téléphone perdu). L'ID seul ne suffit pas : les ID FedaPay sont des
        // numéros qui se suivent, donc devinables. Il faut aussi le numéro de
        // téléphone de l'acheteur (WhatsApp saisi à l'achat ou numéro Mobile Money).
        $refus = __('Aucun billet ne correspond à cet ID de transaction et à ce numéro de téléphone.');

        $telephone = substr(preg_replace('/\D/', '', (string) $request->telephone), -8);
        if (strlen($telephone) < 8) {
            return back()->with('error', $refus)->withInput($champs);
        }

        // Billets payés en ligne uniquement : ni gratuits, ni physiques, ni annulés
        $tickets = Ticket::with('evenement.dates', 'tarif')
            ->where('transaction_id', $transactionId)
            ->where('statut_paiement', 'payé')
            ->where('montant', '>', 0)
            ->whereNull('lot_physique_id')
            ->where(fn ($q) => $q->whereNull('annule')->orWhere('annule', false))
            ->orderBy('date_achat', 'desc')
            ->get();

        // Le numéro saisi doit être celui de l'acheteur (comparaison sur les 8
        // derniers chiffres : indicatif +229 / 01 facultatifs)
        $finTel = fn ($n) => substr(preg_replace('/\D/', '', (string) $n), -8);
        $tickets = $tickets->filter(fn (Ticket $t) => in_array($telephone, array_filter([
            $finTel($t->whatsapp_acheteur), $finTel($t->telephone_acheteur), $finTel($t->telephone_paiement),
        ], fn ($v) => strlen($v) === 8), true))->values();

        if ($tickets->isEmpty()) {
            // Message neutre : ne révèle ni si la transaction existe, ni lequel des deux est faux
            return back()->with('error', $refus)->withInput($champs);
        }

        SendTicketEmailJob::dispatchAfterResponse($tickets->pluck('id')->all(), $emailRecuperation);

        foreach ($tickets as $ticket) {
            Log::create([
                'ticket_id' => $ticket->id,
                'type_operation' => 'recuperation',
                'details' => [
                    'email_recuperation' => strtolower($emailRecuperation),
                    'email_acheteur' => strtolower((string) $ticket->email_acheteur),
                    'autre_email' => strtolower($emailRecuperation) !== strtolower((string) $ticket->email_acheteur),
                ],
                'ip' => $request->ip(),
                'user_agent' => (string) $request->userAgent(),
            ]);
        }

        session()->flash('success', $tickets->count() > 1
            ? "Vos {$tickets->count()} billets ont été envoyés à {$emailRecuperation}."
            : "Votre billet a été envoyé à {$emailRecuperation}.");

        return view('site.resultats', compact('tickets'));
    }

    // Renvoie le ticket par email depuis l'interface admin
    public function renvoyer(int $id)
    {
        $ticket = Ticket::with('evenement')->findOrFail($id);
        $this->authoriserOrganisateur($ticket); // Contrôle de propriété

        if (! $ticket->estDelivrable()) {
            return back()->with('error', 'Ce billet ne peut pas être envoyé : son paiement n\'est pas confirmé.'); // Jamais de billet non payé par email
        }

        try {
            Mail::to($ticket->email_acheteur)->send(new TicketEmail($ticket));
        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de l\'envoi du ticket: '.$e->getMessage());
        }

        Log::create([
            'ticket_id' => $ticket->id,
            'type_operation' => 'envoi',
            'details' => ['methode' => 'renvoi_admin', 'email' => $ticket->email_acheteur], // Contexte : renvoi admin
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return back()->with('success', 'Ticket renvoyé a '.$ticket->email_acheteur);
    }

    // Annule un ticket et restaure les quotas
    public function annuler(int $id)
    {
        $ticket = Ticket::with('evenement.dates', 'tarif')->findOrFail($id);
        $this->authoriserOrganisateur($ticket); // Contrôle de propriété avant toute écriture

        $resultat = DB::transaction(function () use ($id) {
            $locked = Ticket::whereKey($id)->lockForUpdate()->first();

            if (! $locked || ($locked->statut_paiement !== 'payé' && $locked->statut_paiement !== 'en_attente')) {
                return null; // Statut incompatible (ou changé entre-temps)
            }

            $ancienStatut = $locked->statut_paiement;
            $quantite = max(1, (int) $locked->quantite);
            $physique = $locked->lot_physique_id !== null || $locked->source === 'physique';

            // La place n'est rendue que si elle était réellement comptée :
            // - payé : comptée dans quota_vendu (sauf billet physique) ;
            // - en attente : comptée seulement si c'est une réservation en ligne.
            $placeComptee = ! $physique
                && ($ancienStatut === 'payé' || $locked->reservation_expire_le !== null);
            // Le stock du tarif n'est consommé qu'à la confirmation du paiement.
            $tarifCompte = $ancienStatut === 'payé';

            $locked->update([
                'statut_paiement' => 'remboursé', // Marque comme remboursé/annulé
                'reservation_expire_le' => null,
            ]);

            if ($placeComptee && $locked->evenement_id) {
                $evenement = Evenement::whereKey($locked->evenement_id)->lockForUpdate()->first();
                if ($evenement) {
                    $evenement->forceFill([
                        'quota_vendu' => max(0, (int) $evenement->quota_vendu - $quantite),
                    ])->saveQuietly();
                }
            }
            if ($tarifCompte && $locked->tarif_id) {
                $tarif = Tarif::withoutGlobalScope('visible')->whereKey($locked->tarif_id)->lockForUpdate()->first();
                if ($tarif) {
                    $tarif->forceFill([
                        'quantite_vendue' => max(0, (int) $tarif->quantite_vendue - $quantite),
                    ])->saveQuietly();
                }
            }

            Log::create([
                'ticket_id' => $locked->id,
                'type_operation' => 'remboursement',
                'details' => [
                    'ancien_statut' => $ancienStatut,
                    'motif' => 'annulation_admin',
                    'quantite' => $quantite,
                    'place_rendue' => $placeComptee,
                ],
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return $placeComptee;
        });

        if ($resultat === null) {
            return back()->with('error', 'Ce ticket ne peut pas etre annulé.');
        }

        return back()->with('success', $resultat ? 'Ticket annulé et quota restauré.' : 'Ticket annulé.');
    }

    public function create()
    {
        return view('tickets.index');
    }

    public function store(Request $request)
    {
        return back();
    }

    public function edit(int $id)
    {
        return back();
    }

    public function update(Request $request, int $id)
    {
        return back();
    }

    public function destroy(int $id)
    {
        return back();
    }

    // Incrémente le compteur de téléchargements sans modifier updated_at
    // (updated_at sert de clé d'invalidation du cache PDF).
    private function incrementerTelechargement(Ticket $ticket): void
    {
        DB::table($ticket->getTable())
            ->where('id', $ticket->id)
            ->update(['download_count' => $ticket->download_count + 1]);

        $ticket->download_count += 1;
    }

    // Empêche l'injection de formule Excel (CSV) : préfixe par ' les cellules commençant
    // par = + - @ ou une tabulation/retour (interprétés comme formules par Excel/Calc).
    private function neutraliserCelluleCsv(mixed $valeur): mixed
    {
        if (! is_string($valeur) || $valeur === '') {
            return $valeur;
        }

        if (preg_match('/^[\s]*[=+\-@\r\t]/', $valeur)) {
            return "'".$valeur;
        }

        return $valeur;
    }

    // Vérifie que le ticket appartient à un événement de l'organisateur connecté
    private function authoriserOrganisateur(Ticket $ticket): void
    {
        $user = request()->user();
        if (! $user || $user->role === 'super_admin') {
            return; // Le super admin a accès à tout
        }
        if (! $ticket->evenement || $ticket->evenement->user_id !== $user->id) {
            abort(403);
        }
    }
}
