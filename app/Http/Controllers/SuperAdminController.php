<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\DemandeSuperAdminController;
use App\Mail\NewsletterMassEmail;
use App\Mail\RegistrationApproved;
use App\Mail\RegistrationCorrections;
use App\Mail\RegistrationRejected;
use App\Mail\TarifDemandeApprouvee;
use App\Mail\TarifDemandeRefusee;
use App\Mail\TicketEmail;
use App\Models\Agent;
use App\Models\AgentVente;
use App\Models\AffiliateCommission;
use App\Models\AffiliateEventLink;
use App\Models\AttributionAgent;
use App\Models\Consentement;
use App\Models\DemandeRemboursement;
use App\Models\DemandeModificationTarif;
use App\Models\ParametreSite;
use App\Models\Evenement;
use App\Models\Log;
use App\Models\Message;
use App\Models\Newsletter;
use App\Models\OrganizerActivityLog;
use App\Models\Tarif;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\ReconciliationService;
use App\Services\ContratService;
use App\Support\PerPage;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SuperAdminController extends Controller
{
    protected ReconciliationService $reconciliation;

    public function __construct(ReconciliationService $reconciliation)
    {
        $this->reconciliation = $reconciliation;
    }

    // Tableau de bord super admin avec statistiques globales de la plateforme
    public function dashboard(Request $request)
    {
        /** @var User|null $user */
        $user = auth('superadmin')->user();
        abort_unless($user instanceof User, 403);

        // Membre de l'equipe : tableau de bord restreint a son perimetre, sans chiffres d'affaires
        if ($user->estEquipe()) {
            return $this->dashboardEquipe($user);
        }

        $now = now();
        $today = $now->copy()->startOfDay();

        // ---- Filtres ----
        $periode = $request->input('periode', '30');
        $operateur = $request->input('operateur');
        $typeEvenement = $request->input('type_evenement');
        $dateDebut = $request->input('date_debut');
        $dateFin = $request->input('date_fin');

        $typeEvenements = ['spectacle', 'formation', 'conference'];
        $operateurs = ['mtn' => 'MTN MoMo', 'moov' => 'Moov Money', 'celtiis' => 'Celtiis Cash', 'orange' => 'Orange Money', 'togocel' => 'Togocel', 'wave' => 'Wave', 'airtel' => 'Airtel Money', 'free' => 'Free Money'];

        $calendrier = $this->resoudrePeriode($periode, $dateDebut, $dateFin);
        $start = $calendrier['start'];
        $end = $calendrier['end'];
        $prevStart = $calendrier['prev_start'];
        $prevEnd = $calendrier['prev_end'];
        $periodeLabel = $calendrier['label'];

        // Pour la période personnalisée, la période précédente = même durée juste avant la plage choisie
        if ($periode === 'perso') {
            $duree = $start->diffInDays($end);
            $prevStart = $start->copy()->subDays($duree)->startOfDay();
            $prevEnd = $start->copy()->subDay()->endOfDay();
        }

        // ---- Filtre tickets (date + opérateur + type d'événement) ----
        $filtrerTickets = function ($query, Carbon $debut, Carbon $fin) use ($operateur, $typeEvenement) {
            $query->where('date_achat', '>=', $debut)
                ->where('date_achat', '<=', $fin);

            if ($operateur) {
                $query->where(function ($sub) use ($operateur) {
                    if ($operateur === 'especes') {
                        $sub->whereIn('methode_paiement', ['cash', 'especes']);
                    } elseif ($operateur === 'bancaire') {
                        $sub->where('type_paiement', 'bancaire');
                    } elseif ($operateur === 'mobile_money') {
                        $sub->where('type_paiement', 'mobile_money');
                    } else {
                        $sub->where('methode_paiement', $operateur);
                    }
                });
            }

            if ($typeEvenement) {
                $query->whereHas('evenement', fn ($q) => $q->where('type_evenement', $typeEvenement));
            }
        };

        // ---- KPI période courante ----
        $ticketsQuery = Ticket::horsEvenementsInternes()->where('statut_paiement', 'payé');
        $filtrerTickets($ticketsQuery, $start, $end);
        $ticketsVendus = (clone $ticketsQuery)->count();
        $recettesGlobales = (float) (clone $ticketsQuery)->sum('montant');

        $totalUsers = User::whereBetween('created_at', [$start, $end])->count();
        $totalEvenements = Evenement::visiblesPublic()->whereBetween('created_at', [$start, $end])->count();
        $evenementsActifs = Evenement::visiblesPublic()->where('statut', 'publié')->withUpcomingDate()
            ->whereBetween('created_at', [$start, $end])->count();
        $scansPeriode = Log::where('type_operation', 'scan')
            ->whereBetween('created_at', [$start, $end])->count();

        // ---- KPI période précédente (évolution) ----
        $prevTicketsQuery = Ticket::horsEvenementsInternes()->where('statut_paiement', 'payé');
        $filtrerTickets($prevTicketsQuery, $prevStart, $prevEnd);
        $prevTickets = (clone $prevTicketsQuery)->count();
        $prevRecettes = (float) (clone $prevTicketsQuery)->sum('montant');
        $prevUsers = User::whereBetween('created_at', [$prevStart, $prevEnd])->count();
        $prevEvenements = Evenement::visiblesPublic()->whereBetween('created_at', [$prevStart, $prevEnd])->count();

        $ticketsEvolution = $this->evolution($prevTickets, $ticketsVendus);
        $recettesEvolution = $this->evolution($prevRecettes, $recettesGlobales);
        $usersEvolution = $this->evolution($prevUsers, $totalUsers);
        $evenementsEvolution = $this->evolution($prevEvenements, $totalEvenements);

        // ---- Périodes par graphe (chaque graphe a la sienne) ----
        $periodeVentes = $request->input('periode_ventes', '30');
        $periodeReseaux = $request->input('periode_reseaux', '30');
        $periodeCumules = $request->input('periode_cumules', '30');
        $periodeTaux = $request->input('periode_taux', '30');
        $periodeActivite = $request->input('periode_activite', '30');
        $periodeTop = $request->input('periode_top', '30');

        $periodeVentesLabel = $this->periodeLabel($periodeVentes);
        $periodeReseauxLabel = $this->periodeLabel($periodeReseaux);
        $periodeCumulesLabel = $this->periodeLabel($periodeCumules);
        $periodeTauxLabel = $this->periodeLabel($periodeTaux);
        $periodeActiviteLabel = $this->periodeLabel($periodeActivite);
        $periodeTopLabel = $this->periodeLabel($periodeTop);

        $ventesParJour = $this->getVentesParJour($periodeVentes, $dateDebut, $dateFin, $operateur, $typeEvenement);
        $repartitionReseaux = $this->getRepartitionReseaux($periodeReseaux, $dateDebut, $dateFin, $operateur, $typeEvenement);
        $revenusCumules = $this->getRevenusCumulesParJour($periodeCumules, $dateDebut, $dateFin, $operateur, $typeEvenement);
        $tauxReussiteParJour = $this->getTauxReussiteParJour($periodeTaux, $dateDebut, $dateFin, $operateur, $typeEvenement);
        $nouveauxUtilisateursParJour = $this->getUtilisateursParJour($periodeActivite, $dateDebut, $dateFin);
        $scansParJour = $this->getScansParJour($periodeActivite, $dateDebut, $dateFin);
        $topEvenements = $this->getTopEvenements($periodeTop, $dateDebut, $dateFin, $operateur, $typeEvenement);

        // ---- Ventes des 7 derniers jours pour graphique (défaut) ----
        $ventes7Jours = collect();
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $ventes7Jours->push([
                'date' => $day->isoFormat('D MMM'),
                'tickets' => Ticket::horsEvenementsInternes()->where('statut_paiement', 'payé')->whereDate('date_achat', $day)->count(),
                'revenus' => Ticket::horsEvenementsInternes()->where('statut_paiement', 'payé')->whereDate('date_achat', $day)->sum('montant'),
            ]);
        }

        $usersParRole = [
            'etudiants' => Ticket::horsEvenementsInternes()->where('nom_tarif', 'like', '%tudiant%')->where('statut_paiement', 'payé')->distinct('email_acheteur')->count('email_acheteur'),
            'externes' => Ticket::horsEvenementsInternes()->where('nom_tarif', 'not like', '%tudiant%')->where('statut_paiement', 'payé')->distinct('email_acheteur')->count('email_acheteur'),
            'admins' => User::whereIn('role', ['admin', 'super_admin'])->count(),
        ];

        // Activité en direct
        $activiteEnDirect = Log::with(['ticket.evenement'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(function ($log) {
                $evenement = $log->ticket?->evenement?->titre ?? 'N/A';

                return [
                    'action' => $log->type_operation,
                    'evenement' => $evenement,
                    'date' => $log->created_at->diffForHumans(),
                    'ip' => $log->ip ?? '-',
                ];
            });

        try {
            $activitesOrganisateurs = OrganizerActivityLog::with('user')
                ->orderByDesc('created_at')
                ->limit(20)
                ->get();
        } catch (\Throwable $e) {
            $activitesOrganisateurs = collect();
        }

        // Alertes de sécurité
        $scanInvalides = Log::where('type_operation', 'scan')
            ->where('details->resultat', '!=', 'valide')
            ->where('created_at', '>=', $today)
            ->count();
        $paiementsEchoues = Ticket::horsEvenementsInternes()->where('statut_paiement', 'échoué')->count();
        // Tickets suspects (>3 achats par même email/événement)
        $ticketsDupliques = Ticket::horsEvenementsInternes()->select('email_acheteur', 'evenement_id', DB::raw('count(*) as total'))
            ->where('statut_paiement', 'payé')
            ->groupBy('email_acheteur', 'evenement_id')
            ->having('total', '>', 3)
            ->get()->count();

        // Indicateurs financiers
        $transactionsReussies = Ticket::horsEvenementsInternes()->where('statut_paiement', 'payé')->where('transaction_id', 'not like', 'GRATUIT-%')->count();
        $transactionsEchouees = Ticket::horsEvenementsInternes()->where('statut_paiement', 'échoué')->count();
        $montantsJournaliers = Ticket::horsEvenementsInternes()->where('statut_paiement', 'payé')->whereDate('date_achat', $today)->sum('montant');
        $commissionParEvenement = Ticket::horsEvenementsInternes()->where('statut_paiement', 'payé')
            ->select('evenement_id', DB::raw('SUM(montant) as total'))
            ->groupBy('evenement_id')
            ->get();
        $evenementsCommission = Evenement::with('user')
            ->whereIn('id', $commissionParEvenement->pluck('evenement_id'))
            ->get()
            ->keyBy('id');
        // Commission e-ticket perçue par PaxEvent, part de l'acheteur + part de l'organisateur.
        $ticketsCommission = Ticket::horsEvenementsInternes()->where('statut_paiement', 'payé')
            ->with('evenement')
            ->get(['evenement_id', 'montant', 'cashback_montant', 'affiliation_pourcentage', 'methode_paiement', 'source']);
        $commissionPlateforme = \App\Services\CommissionAcheteur::surCollection($ticketsCommission)
            + \App\Services\CommissionAcheteur::surCollectionOrganisateur($ticketsCommission);
        $commissionPct = \App\Services\CommissionAcheteur::taux();

        $messagesNonLus = Message::where('lu', false)->whereNull('user_id')->count();
        $newsletterCount = Newsletter::where('actif', true)->count();

        return view('superadmin.dashboard', compact(
            'totalUsers', 'totalEvenements', 'ticketsVendus',
            'recettesGlobales', 'evenementsActifs', 'scansPeriode',
            'ticketsEvolution', 'recettesEvolution', 'usersEvolution', 'evenementsEvolution',
            'ventesParJour', 'revenusCumules', 'nouveauxUtilisateursParJour',
            'scansParJour', 'tauxReussiteParJour', 'repartitionReseaux',
            'periode', 'operateur', 'typeEvenement', 'dateDebut', 'dateFin',
            'periodeLabel', 'typeEvenements', 'operateurs',
            'periodeVentes', 'periodeReseaux', 'periodeCumules', 'periodeTaux', 'periodeActivite', 'periodeTop',
            'periodeVentesLabel', 'periodeReseauxLabel', 'periodeCumulesLabel', 'periodeTauxLabel', 'periodeActiviteLabel', 'periodeTopLabel',
            'ventes7Jours',
            'usersParRole', 'topEvenements', 'activiteEnDirect', 'activitesOrganisateurs',
            'scanInvalides', 'paiementsEchoues', 'ticketsDupliques',
            'transactionsReussies', 'transactionsEchouees',
            'montantsJournaliers', 'commissionPlateforme',
            'commissionPct',
            'messagesNonLus', 'newsletterCount'
        ));
    }

    // Tableau de bord restreint pour un membre de l'equipe : uniquement son perimetre, aucun chiffre d'affaires
    private function dashboardEquipe(User $user)
    {
        $donnees = [
            'role' => $user->libelleRoleEquipe(),
            'organisateursEnAttente' => collect(),
            'nbOrganisateursEnAttente' => 0,
            'retraitsEnAttente' => collect(),
            'nbRetraitsEnAttente' => 0,
            'messagesNonLus' => collect(),
            'nbMessagesNonLus' => 0,
            'incidentsTechniques' => collect(),
            'nbIncidentsTechniques' => 0,
        ];

        if ($user->peut('organisateurs.consulter')) {
            $donnees['organisateursEnAttente'] = User::where('role', 'admin')->where('interne', false)
                ->whereIn('statut', ['en_attente', 'corrections_apportees'])
                ->orderBy('created_at', 'desc')->limit(6)->get();
            $donnees['nbOrganisateursEnAttente'] = User::where('role', 'admin')->where('interne', false)
                ->whereIn('statut', ['en_attente', 'corrections_apportees'])->count();
        }

        if ($user->peut('retraits.consulter')) {
            $donnees['retraitsEnAttente'] = Withdrawal::with('user')->where('status', 'en_attente')
                ->orderBy('created_at', 'asc')->limit(6)->get();
            $donnees['nbRetraitsEnAttente'] = Withdrawal::where('status', 'en_attente')->count();
        }

        if ($user->peut('notifications.consulter')) {
            $donnees['messagesNonLus'] = Message::where('lu', false)->whereNull('user_id')
                ->orderBy('created_at', 'desc')->limit(6)->get();
            $donnees['nbMessagesNonLus'] = Message::where('lu', false)->whereNull('user_id')->count();
        }

        if ($user->peut('support.consulter')) {
            $donnees['incidentsTechniques'] = Ticket::horsEvenementsInternes()->where('statut_paiement', 'en_attente')
                ->whereNotNull('fedapay_transaction_id')
                ->orderBy('created_at', 'desc')->limit(6)->get();
            $donnees['nbIncidentsTechniques'] = Ticket::horsEvenementsInternes()->where('statut_paiement', 'en_attente')
                ->whereNotNull('fedapay_transaction_id')->count();
        }

        return view('superadmin.dashboard-equipe', $donnees);
    }

    // Résout la période (start/end + période précédente) selon le filtre choisi
    private function resoudrePeriode(string $periode, ?string $dateDebut, ?string $dateFin): array
    {
        $now = now();

        return match ($periode) {
            '7' => [
                'start' => $now->copy()->subDays(6)->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'prev_start' => $now->copy()->subDays(13)->startOfDay(),
                'prev_end' => $now->copy()->subDays(7)->endOfDay(),
                'label' => '7 jours',
            ],
            '90' => [
                'start' => $now->copy()->subDays(89)->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'prev_start' => $now->copy()->subDays(179)->startOfDay(),
                'prev_end' => $now->copy()->subDays(90)->endOfDay(),
                'label' => '90 jours',
            ],
            'mois' => [
                'start' => $now->copy()->startOfMonth(),
                'end' => $now->copy()->endOfDay(),
                'prev_start' => $now->copy()->subMonth()->startOfMonth(),
                'prev_end' => $now->copy()->subMonth()->endOfMonth(),
                'label' => 'Ce mois-ci',
            ],
            'perso' => [
                'start' => $dateDebut ? Carbon::parse($dateDebut)->startOfDay() : $now->copy()->subDays(29)->startOfDay(),
                'end' => $dateFin ? Carbon::parse($dateFin)->endOfDay() : $now->copy()->endOfDay(),
                'prev_start' => null,
                'prev_end' => null,
                'label' => 'Personnalisée',
            ],
            default => [
                'start' => $now->copy()->subDays(29)->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'prev_start' => $now->copy()->subDays(59)->startOfDay(),
                'prev_end' => $now->copy()->subDays(30)->endOfDay(),
                'label' => '30 jours',
            ],
        };
    }

    // Libellé d'une période (pour afficher la période active d'un graphe)
    private function periodeLabel(string $periode): string
    {
        return match ($periode) {
            '7' => '7 jours',
            '90' => '90 jours',
            'mois' => 'Ce mois-ci',
            'perso' => 'Personnalisée',
            default => '30 jours',
        };
    }

    // Résout une période (start/end) pour un graphe donné
    private function periodeRange(string $periode, ?string $dateDebut, ?string $dateFin): array
    {
        $now = now();

        return match ($periode) {
            '7' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            '90' => [$now->copy()->subDays(89)->startOfDay(), $now->copy()->endOfDay()],
            'mois' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'perso' => [
                $dateDebut ? Carbon::parse($dateDebut)->startOfDay() : $now->copy()->subDays(29)->startOfDay(),
                $dateFin ? Carbon::parse($dateFin)->endOfDay() : $now->copy()->endOfDay(),
            ],
            default => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
        };
    }

    // Génère la liste des points (jours ou semaines) entre start et end
    private function genererPoints(Carbon $start, Carbon $end): \Illuminate\Support\Collection
    {
        $points = collect();
        $pas = $start->diffInDays($end) <= 31 ? 'day' : 'week';

        if ($pas === 'day') {
            $cursor = $start->copy();
            while ($cursor <= $end) {
                $points->push($cursor->copy());
                $cursor->addDay();
            }
        } else {
            $cursor = $start->copy()->startOfWeek();
            while ($cursor <= $end) {
                $points->push($cursor->copy());
                $cursor->addWeek();
            }
        }

        return $points;
    }

    // Filtre une requête tickets par opérateur et type d'événement
    private function filtrerTickets($query, ?string $operateur, ?string $typeEvenement)
    {
        if ($operateur) {
            $query->where(function ($sub) use ($operateur) {
                if ($operateur === 'especes') {
                    $sub->whereIn('methode_paiement', ['cash', 'especes']);
                } elseif ($operateur === 'bancaire') {
                    $sub->where('type_paiement', 'bancaire');
                } elseif ($operateur === 'mobile_money') {
                    $sub->where('type_paiement', 'mobile_money');
                } else {
                    $sub->where('methode_paiement', $operateur);
                }
            });
        }
        if ($typeEvenement) {
            $query->whereHas('evenement', fn ($q) => $q->where('type_evenement', $typeEvenement));
        }
    }

    // Ventes (tickets + montant) par jour/semaine
    private function getVentesParJour(string $periode, ?string $dateDebut, ?string $dateFin, ?string $operateur, ?string $typeEvenement): array
    {
        [$start, $end] = $this->periodeRange($periode, $dateDebut, $dateFin);

        $tickets = Ticket::horsEvenementsInternes()->where('statut_paiement', 'payé')->whereBetween('date_achat', [$start, $end]);
        $this->filtrerTickets($tickets, $operateur, $typeEvenement);

        $ticketsParJour = (clone $tickets)
            ->selectRaw('DATE(date_achat) as jour, COUNT(*) as nb, SUM(montant) as montant')
            ->groupBy('jour')
            ->pluck('nb', 'jour');
        $montantsParJour = (clone $tickets)
            ->selectRaw('DATE(date_achat) as jour, SUM(montant) as montant')
            ->groupBy('jour')
            ->pluck('montant', 'jour');

        return $this->genererPoints($start, $end)->map(fn ($jour) => [
            'date' => $jour->isoFormat('D MMM'),
            'tickets' => (int) ($ticketsParJour[$jour->format('Y-m-d')] ?? 0),
            'montant' => (float) ($montantsParJour[$jour->format('Y-m-d')] ?? 0),
        ])->values()->all();
    }

    // Revenus cumulés par jour/semaine
    private function getRevenusCumulesParJour(string $periode, ?string $dateDebut, ?string $dateFin, ?string $operateur, ?string $typeEvenement): array
    {
        [$start, $end] = $this->periodeRange($periode, $dateDebut, $dateFin);

        $tickets = Ticket::horsEvenementsInternes()->where('statut_paiement', 'payé')->whereBetween('date_achat', [$start, $end]);
        $this->filtrerTickets($tickets, $operateur, $typeEvenement);

        $montantsParJour = (clone $tickets)
            ->selectRaw('DATE(date_achat) as jour, SUM(montant) as montant')
            ->groupBy('jour')
            ->pluck('montant', 'jour');

        $cumul = 0.0;
        return $this->genererPoints($start, $end)->map(function ($jour) use (&$cumul, $montantsParJour) {
            $cumul += (float) ($montantsParJour[$jour->format('Y-m-d')] ?? 0);
            return ['date' => $jour->isoFormat('D MMM'), 'montant' => round($cumul, 2)];
        })->values()->all();
    }

    // Taux de réussite des paiements par jour/semaine
    private function getTauxReussiteParJour(string $periode, ?string $dateDebut, ?string $dateFin, ?string $operateur, ?string $typeEvenement): array
    {
        [$start, $end] = $this->periodeRange($periode, $dateDebut, $dateFin);

        $paiements = Ticket::horsEvenementsInternes()->whereIn('statut_paiement', ['payé', 'échoué'])
            ->whereBetween('date_achat', [$start, $end]);
        $this->filtrerTickets($paiements, $operateur, $typeEvenement);

        $paiementsParJour = (clone $paiements)
            ->selectRaw('DATE(date_achat) as jour, COUNT(*) as nb, SUM(CASE WHEN statut_paiement = "payé" THEN 1 ELSE 0 END) as ok')
            ->groupBy('jour')
            ->get()
            ->keyBy('jour');

        return $this->genererPoints($start, $end)->map(function ($jour) use ($paiementsParJour) {
            $key = $jour->format('Y-m-d');
            $row = $paiementsParJour->get($key);
            $nb = (int) ($row->nb ?? 0);
            $ok = (int) ($row->ok ?? 0);
            return ['date' => $jour->isoFormat('D MMM'), 'taux' => $nb > 0 ? round(($ok / $nb) * 100, 1) : 100.0];
        })->values()->all();
    }

    // Nouveaux utilisateurs par jour/semaine
    private function getUtilisateursParJour(string $periode, ?string $dateDebut, ?string $dateFin): array
    {
        [$start, $end] = $this->periodeRange($periode, $dateDebut, $dateFin);

        $parJour = User::whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as jour, COUNT(*) as nb')
            ->groupBy('jour')
            ->pluck('nb', 'jour');

        return $this->genererPoints($start, $end)->map(fn ($jour) => [
            'date' => $jour->isoFormat('D MMM'),
            'nb' => (int) ($parJour[$jour->format('Y-m-d')] ?? 0),
        ])->values()->all();
    }

    // Scans par jour/semaine
    private function getScansParJour(string $periode, ?string $dateDebut, ?string $dateFin): array
    {
        [$start, $end] = $this->periodeRange($periode, $dateDebut, $dateFin);

        $parJour = Log::where('type_operation', 'scan')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as jour, COUNT(*) as nb')
            ->groupBy('jour')
            ->pluck('nb', 'jour');

        return $this->genererPoints($start, $end)->map(fn ($jour) => [
            'date' => $jour->isoFormat('D MMM'),
            'nb' => (int) ($parJour[$jour->format('Y-m-d')] ?? 0),
        ])->values()->all();
    }

    // Top événements par ventes sur une période
    private function getTopEvenements(string $periode, ?string $dateDebut, ?string $dateFin, ?string $operateur, ?string $typeEvenement): \Illuminate\Support\Collection
    {
        [$start, $end] = $this->periodeRange($periode, $dateDebut, $dateFin);

        $query = Evenement::where('interne', false)->withCount(['tickets as tickets_vendus' => function ($q) use ($start, $end, $operateur, $typeEvenement) {
            $q->where('statut_paiement', 'payé')->whereBetween('date_achat', [$start, $end]);
            if ($operateur) {
                $q->where(function ($sub) use ($operateur) {
                    if ($operateur === 'especes') {
                        $sub->whereIn('methode_paiement', ['cash', 'especes']);
                    } elseif ($operateur === 'bancaire') {
                        $sub->where('type_paiement', 'bancaire');
                    } elseif ($operateur === 'mobile_money') {
                        $sub->where('type_paiement', 'mobile_money');
                    } else {
                        $sub->where('methode_paiement', $operateur);
                    }
                });
            }
        }])
            ->where('statut', 'publié')
            ->orderByDesc('tickets_vendus')
            ->limit(10)
            ->get();

        return $query->map(function ($e) {
            $remplissage = $e->capacite > 0 ? round(($e->tickets_vendus / $e->capacite) * 100) : 0;
            return [
                'titre' => $e->titre,
                'tickets' => $e->tickets_vendus,
                'remplissage' => $remplissage,
            ];
        });
    }

    // Répartition des paiements mobiles par opérateur (MTN / Moov / Celtiis / Autres)
    private function getRepartitionReseaux(string $periode, ?string $dateDebut, ?string $dateFin, ?string $operateur, ?string $typeEvenement): array
    {
        [$start, $end] = $this->periodeRange($periode, $dateDebut, $dateFin);

        $base = Ticket::horsEvenementsInternes()->where('statut_paiement', 'payé')
            ->whereBetween('date_achat', [$start, $end]);

        if ($typeEvenement) {
            $base->whereHas('evenement', fn ($q) => $q->where('type_evenement', $typeEvenement));
        }

        $total = (clone $base)->count();

        $parReseau = (clone $base)
            ->where('type_paiement', 'mobile_money')
            ->select('methode_paiement', DB::raw('COUNT(*) as total'), DB::raw('SUM(montant) as montant'))
            ->groupBy('methode_paiement')
            ->get()
            ->keyBy('methode_paiement');

        $reseaux = ['mtn' => 'MTN MoMo', 'moov' => 'Moov Money', 'celtiis' => 'Celtiis Cash'];

        $resultat = [];
        foreach ($reseaux as $cle => $label) {
            $count = (int) ($parReseau->get($cle)->total ?? 0);
            $montant = (int) ($parReseau->get($cle)->montant ?? 0);
            $resultat[] = [
                'label' => $label,
                'count' => $count,
                'montant' => $montant,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0,
            ];
        }

        $autres = $parReseau->reject(fn ($d, $k) => in_array($k, ['mtn', 'moov', 'celtiis']));
        $countAutres = (int) $autres->sum('total');
        $resultat[] = [
            'label' => 'Autres / Indéterminé',
            'count' => $countAutres,
            'montant' => (int) $autres->sum('montant'),
            'percentage' => $total > 0 ? round(($countAutres / $total) * 100, 1) : 0,
        ];

        return $resultat;
    }

    // Calcule le pourcentage d'évolution entre deux valeurs
    private function evolution($previous, $current): float
    {
        if ($previous == 0) {
            return $current > 0 ? 100.0 : 0.0;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }

    // Liste de tous les utilisateurs
    public function utilisateurs(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $type = in_array($request->input('type'), ['comptes', 'agents', 'vendeurs'], true) ? $request->input('type') : 'tous';

        $users = User::withCount('evenements')
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('nom', 'like', "%{$q}%")
                    ->orWhere('prenom', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('telephone', 'like', "%{$q}%");
            }))
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve(), ['*'], 'page')
            ->withQueryString();

        // Agents de scan et de vente : recherche sur le nom, l'email,
        // l'événement ou l'organisateur.
        $rechercheAgent = fn ($query) => $query->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
            $sub->where('nom', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhereHas('evenement', fn ($e) => $e->where('titre', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('nom', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")));
        }));

        $agents = $rechercheAgent(\App\Models\Agent::with('evenement.user'))
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve(), ['*'], 'agents_page')
            ->withQueryString();

        $vendeurs = $rechercheAgent(\App\Models\AgentVente::with('evenement.user'))
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve(), ['*'], 'vendeurs_page')
            ->withQueryString();

        return view('superadmin.utilisateurs', compact('users', 'agents', 'vendeurs', 'q', 'type'));
    }

    // Liste des organisateurs avec leurs statistiques
    public function organisateurs(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $statut = $request->input('statut');

        $organisateurs = User::where('role', 'admin')->where('interne', false)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nom', 'like', "%{$q}%")
                        ->orWhere('prenom', 'like', "%{$q}%")
                        ->orWhereRaw("CONCAT(COALESCE(prenom,''), ' ', COALESCE(nom,'')) LIKE ?", ["%{$q}%"])
                        ->orWhereRaw("CONCAT(COALESCE(nom,''), ' ', COALESCE(prenom,'')) LIKE ?", ["%{$q}%"]);
                });
            })
            ->when($statut !== null && $statut !== '', fn ($query) => $query->where('statut', $statut))
            ->withCount('evenements')
            ->withSum(['evenements as tickets_vendus' => function ($q) {
                $q->where('statut', 'publié');
            }], 'quota_vendu')
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve())
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('superadmin.partials.organisateurs-table', compact('organisateurs'))->render(),
                'count' => $organisateurs->total(),
            ]);
        }

        return view('superadmin.organisateurs', compact('organisateurs'));
    }

    // Liste de tous les événements, avec recherche par nom et filtre par organisateur
    public function evenements(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $organisateur = trim((string) $request->input('organisateur'));

        $evenements = Evenement::with('user')
            ->where('interne', false)
            ->when($q !== '', fn ($query) => $query->where('titre', 'like', "%{$q}%"))
            ->when($organisateur !== '', fn ($query) => $query->where('user_id', $organisateur))
            ->withCount(['tickets as tickets_vendus' => fn ($query) => $query->where('statut_paiement', 'payé')])
            ->withSum(['tickets as recettes' => fn ($query) => $query->where('statut_paiement', 'payé')], 'montant')
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve())
            ->withQueryString();

        // Organisateurs ayant au moins un événement public, pour la liste déroulante
        $organisateurs = User::where('role', 'admin')
            ->where('interne', false)
            ->whereHas('evenements', fn ($query) => $query->where('interne', false))
            ->orderBy('nom')
            ->get(['id', 'nom', 'prenom', 'email']);

        return view('superadmin.evenements', compact('evenements', 'organisateurs', 'q', 'organisateur'));
    }

    // Liste des transactions financières
    public function transactions()
    {
        $transactions = Ticket::horsEvenementsInternes()->whereNotNull('transaction_id')
            ->where('transaction_id', 'not like', 'GRATUIT-%')
            ->with('evenement')
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve());

        return view('superadmin.transactions', compact('transactions'));
    }

    // Liste de tous les tickets
    public function tickets()
    {
        $allTickets = Ticket::horsEvenementsInternes()->with('evenement')->orderByDesc('created_at')->paginate(PerPage::resolve());

        return view('superadmin.tickets', compact('allTickets'));
    }

    // Renvoie le billet existant par email, sans créer de ticket ni toucher aux quotas.
    public function renvoyerTicket(Ticket $ticket)
    {
        $resultat = $this->reconciliation->renvoyerEmail($ticket);

        return back()->with(
            $resultat['success'] ? 'success' : 'error',
            $resultat['message']
        );
    }

    // Liste des acheteurs (nom, email, WhatsApp) avec filtres et export CSV
    public function acheteurs(Request $request)
    {
        $acheteurs = $this->acheteursQuery($request)
            ->orderBy('date_achat', 'desc')
            ->paginate(PerPage::resolve())
            ->withQueryString();

        $evenements = Evenement::visiblesPublic()->orderByDesc('created_at')->get(['id', 'titre']);

        return view('superadmin.acheteurs', compact('acheteurs', 'evenements'));
    }

    // Export CSV des acheteurs (mêmes filtres que la page)
    public function acheteursExport(Request $request)
    {
        $acheteurs = $this->acheteursQuery($request)->orderBy('date_achat', 'desc')->get();

        $filename = 'acheteurs-'.date('Y-m-d-Hi').'.csv';

        return response()->streamDownload(function () use ($acheteurs) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Nom', 'Email', 'WhatsApp', 'Telephone', 'Evenement',
                'Date achat', 'Montant (FCFA)', 'Statut', 'Reference',
            ], ';', '"', '\\');

            foreach ($acheteurs as $t) {
                $dateAchat = $t->date_achat ?? $t->created_at;

                fputcsv($out, [
                    $this->neutraliserCelluleCsv($t->nom_acheteur ?? '-'),
                    $this->neutraliserCelluleCsv($t->email_acheteur ?? '-'),
                    $this->neutraliserCelluleCsv($t->whatsapp_acheteur ?? '-'),
                    $this->neutraliserCelluleCsv($t->telephone_paiement ?? $t->telephone_acheteur ?? '-'),
                    $this->neutraliserCelluleCsv($t->evenement?->titre ?? '-'),
                    "\t".$this->neutraliserCelluleCsv($dateAchat?->format('d/m/Y H:i') ?? '-'),
                    number_format((float) $t->montant, 0, ',', ' '),
                    $this->neutraliserCelluleCsv($t->statut_paiement),
                    $this->neutraliserCelluleCsv($t->code_unique),
                ], ';', '"', '\\');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Empêche l'injection de formule Excel (CSV) : préfixe par ' les cellules commençant
    // par = + - @ ou une tabulation (interprétés comme formules par Excel/Calc).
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

    // Requête commune à la liste et à l'export (recherche, événement, période)
    private function acheteursQuery(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        $q = trim((string) $request->input('q'));
        $evenementId = (int) $request->input('evenement_id');
        $debut = $request->input('debut');
        $fin = $request->input('fin');
        $statut = $request->input('statut');

        $query = Ticket::horsEvenementsInternes()->with('evenement');

        if ($q !== '') {
            $query->where(function ($b) use ($q) {
                $b->where('email_acheteur', 'like', "%{$q}%")
                    ->orWhere('nom_acheteur', 'like', "%{$q}%")
                    ->orWhere('whatsapp_acheteur', 'like', "%{$q}%")
                    ->orWhere('telephone_acheteur', 'like', "%{$q}%")
                    ->orWhere('telephone_paiement', 'like', "%{$q}%")
                    ->orWhere('code_unique', 'like', "%{$q}%");
            });
        }

        if ($evenementId > 0) {
            $query->where('evenement_id', $evenementId);
        }

        if ($debut && strtotime($debut) !== false) {
            $query->whereDate('date_achat', '>=', Carbon::parse($debut)->startOfDay());
        }

        if ($fin && strtotime($fin) !== false) {
            $query->whereDate('date_achat', '<=', Carbon::parse($fin)->endOfDay());
        }

        if ($statut !== '' && $statut !== null) {
            $query->where('statut_paiement', $statut);
        }

        return $query;
    }

    // Historique des scans
    public function scans()
    {
        $logs = Log::with('ticket.evenement')
            ->where('type_operation', 'scan')
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve());

        return view('superadmin.scans', compact('logs'));
    }

    // Statistiques par événement
    public function statistiques()
    {
        $evenements = Evenement::visiblesPublic()->select('id', 'titre', 'capacite', 'quota_vendu', 'date_event', 'statut', 'gratuit')
            ->withCount('dates')
            ->withSum(['tickets as recettes' => fn ($q) => $q->where('statut_paiement', 'payé')], 'montant')
            ->orderByDesc('date_event')
            ->get();

        return view('superadmin.statistiques', compact('evenements'));
    }

    // Logs de sécurité (échecs de paiement, erreurs)
    public function securite()
    {
        $logsSuspects = Log::whereIn('type_operation', ['echec_paiement', 'erreur_paiement', 'reconciliation'])
            ->with('ticket.evenement')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return view('superadmin.securite', compact('logsSuspects'));
    }

    // Notifications non lues (messages système, hors campagnes marketing)
    public function notifications()
    {
        $messages = Message::with('evenement')
            ->whereNull('user_id')
            ->where('objet', '!=', DemandeSuperAdminController::OBJET_CAMPAGNE)
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve());

        return view('superadmin.notifications', compact('messages'));
    }

    // Demandes de campagnes marketing ciblées (Booster / promouvoir un événement) - réservé aux super admins
    public function campagnesMarketing()
    {
        $this->exigerSuperAdmin();

        $messages = Message::with('evenement')
            ->whereNull('user_id')
            ->where('objet', DemandeSuperAdminController::OBJET_CAMPAGNE)
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve());

        return view('superadmin.campagnes', compact('messages'));
    }

    // Page détail d'une demande de campagne marketing (actions rapides + réponse pré-remplie)
    public function voirCampagne(Message $message)
    {
        $this->exigerSuperAdmin();

        if ($message->user_id !== null || $message->objet !== DemandeSuperAdminController::OBJET_CAMPAGNE) {
            abort(404);
        }

        $message->load('evenement');

        if (! $message->lu) {
            $message->update(['lu' => true]);
        }

        return view('superadmin.campagne-show', compact('message'));
    }

    // Marque une notification comme lue
    public function lireNotification(Message $message)
    {
        if ($message->user_id !== null) {
            abort(403); // Notification système uniquement
        }
        $message->update(['lu' => true]);

        return response()->json(['success' => true]);
    }

    // Supprime une notification
    public function supprimerNotification(Message $message)
    {
        if ($message->user_id !== null) {
            abort(403); // Notification système uniquement
        }
        $message->delete();

        return back()->with('success', 'Notification supprimée.');
    }

    // Répond à une notification système (demande d'organisateur) : envoie une note par email à l'expéditeur
    public function repondreNotification(Request $request, Message $message)
    {
        if ($message->user_id !== null) {
            abort(403); // Notification système uniquement
        }

        $validated = $request->validate([
            'note' => 'required|string|max:5000',
        ]);

        $note = trim($validated['note']);
        $expediteurEmail = $message->email ?: $message->email_achat;

        if (! $expediteurEmail) {
            return back()->with('error', 'Aucun email associé à cette notification.');
        }

        $destinataire = $message->nom_complet ?: 'cher organisateur';

        Mail::mailer('support')->send('emails.message-paxevent', ['texte' => $note], function ($mail) use ($expediteurEmail, $message) {
            $mail->from(config('mail.support_address'), 'Support PaxEvent')
                ->to($expediteurEmail)
                ->subject('Réponse PaxEvent — '.($message->objet ?: 'Votre demande'));
        });

        $message->update([
            'lu' => true,
            'reponse_admin' => $note,
            'date_reponse' => now(),
        ]);

        Log::create([
            'type_operation' => 'notification_repondue',
            'ticket_id' => null,
            'details' => $this->avecActeur([
                'message_id' => $message->id,
                'email' => $expediteurEmail,
                'sujet' => $message->objet,
                'envoye_par' => auth('superadmin')->user()->email,
            ]),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return back()->with('success', "Note envoyée par email à {$expediteurEmail}.");
    }

    // Page des paramètres super admin
    public function parametres()
    {
        $user = auth('superadmin')->user();
        $equipe = User::where('role', 'equipe')->orderBy('created_at', 'desc')->get();
        $rolesEquipe = User::ROLES_EQUIPE;
        $suivi = ParametreSite::suivi();

        return view('superadmin.parametres', compact('user', 'equipe', 'rolesEquipe', 'suivi'));
    }

    // ==================== GESTION DE L'EQUIPE (super_admin uniquement) ====================

    private function exigerSuperAdmin(): void
    {
        /** @var User|null $user */
        $user = auth('superadmin')->user();

        abort_unless($user?->estSuperAdmin(), 403, 'Acces non autorise.');
    }

    // Ajout d'un membre de l'equipe : creation du compte avec mot de passe temporaire
    public function ajouterMembreEquipe(Request $request)
    {
        $this->exigerSuperAdmin();

        $donnees = $request->validate([
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'email' => 'required|email:filter|max:191|unique:users,email',
            'pseudo' => 'required|string|min:3|max:50|unique:users,pseudo|regex:/^[a-zA-Z0-9_.-]+$/',
            'mot_de_passe' => 'required|string|min:8|max:255',
        ], [
            'pseudo.unique' => 'Ce pseudo est deja utilise.',
            'pseudo.regex' => 'Le pseudo ne peut contenir que des lettres, chiffres, points, tirets et underscores.',
            'email.unique' => 'Cette adresse email est deja utilisee.',
        ]);

        $membre = User::create([
            'nom' => $donnees['nom'],
            'prenom' => $donnees['prenom'],
            'email' => strtolower($donnees['email']),
            'pseudo' => $donnees['pseudo'],
            'mot_de_passe' => \Illuminate\Support\Facades\Hash::make($donnees['mot_de_passe']),
            'role' => 'equipe',
            'statut' => 'actif',
            'permissions' => ['role' => null, 'acces' => []],
            'must_change_password' => true,
        ]);

        Log::create([
            'type_operation' => 'equipe_ajoutee',
            'ticket_id' => null,
            'details' => [
                'membre_id' => $membre->id,
                'nom_complet' => $membre->prenom . ' ' . $membre->nom,
                'email' => $membre->email,
                'permissions' => $membre->permissions,
                'cree_par' => auth('superadmin')->user()->email,
            ],
        ]);

        try {
            Mail::to($membre->email)->send(new \App\Mail\EquipeMembreCree($membre, $donnees['mot_de_passe']));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Email identifiants equipe non envoye : ' . $e->getMessage());
        }

        return back()
            ->with('success', "Membre ajoute. Connexion : pseudo {$membre->pseudo} + mot de passe temporaire (a changer a la premiere connexion).")
            ->with('ouvrir_roles', $membre->id);
    }

    // Attribution du role et des acces fins (etape 2) a un membre existant
    public function majRolesMembreEquipe(Request $request, User $membre)
    {
        $this->exigerSuperAdmin();
        abort_unless($membre->estEquipe(), 404);

        $donnees = $request->validate([
            'role' => 'required|in:' . implode(',', array_keys(User::ROLES_EQUIPE)),
            'acces' => 'nullable|array',
            'acces.*' => 'in:' . implode(',', array_merge(...array_values(array_map('array_keys', User::ACCES_PAR_ROLE)))),
        ], [
            'role.required' => 'Choisissez un role.',
            'role.in' => 'Role inconnu.',
        ]);

        // Ne conserver que les acces qui existent pour le role choisi
        $accesAutorises = array_intersect(
            $donnees['acces'] ?? [],
            array_keys(User::ACCES_PAR_ROLE[$donnees['role']] ?? [])
        );

        $nouveau = ['role' => $donnees['role'], 'acces' => array_values($accesAutorises)];
        $anciens = (array) ($membre->permissions ?? []);
        $membre->update(['permissions' => $nouveau]);

        if ($anciens !== $nouveau) {
            Log::create([
                'type_operation' => 'equipe_roles_modifies',
                'ticket_id' => null,
                'details' => [
                    'membre_id' => $membre->id,
                    'avant' => $anciens,
                    'apres' => $nouveau,
                    'modifie_par' => auth('superadmin')->user()->email,
                ],
            ]);
        }

        return back()->with('success', 'Acces mis a jour pour ' . $membre->prenom . ' ' . $membre->nom . '.');
    }

    public function basculerStatutMembreEquipe(User $membre)
    {
        $this->exigerSuperAdmin();
        abort_unless($membre->estEquipe(), 404);

        $nouveauStatut = $membre->statut === 'actif' ? 'suspendu' : 'actif';
        $membre->update(['statut' => $nouveauStatut]);

        Log::create([
            'type_operation' => 'equipe_statut_modifie',
            'ticket_id' => null,
            'details' => [
                'membre_id' => $membre->id,
                'statut' => $nouveauStatut,
                'modifie_par' => auth('superadmin')->user()->email,
            ],
        ]);

        return back()->with('success', 'Membre ' . ($nouveauStatut === 'actif' ? 'reactive' : 'desactive') . '.');
    }

    public function reinitialiserMdpMembreEquipe(Request $request, User $membre)
    {
        $this->exigerSuperAdmin();
        abort_unless($membre->estEquipe(), 404);

        $donnees = $request->validate([
            'mot_de_passe' => 'nullable|string|min:8|max:255',
        ]);
        $mdp = $donnees['mot_de_passe'] ?: substr(bin2hex(random_bytes(6)), 0, 10);

        $membre->update([
            'mot_de_passe' => \Illuminate\Support\Facades\Hash::make($mdp),
            'must_change_password' => true,
        ]);

        try {
            Mail::to($membre->email)->send(new \App\Mail\EquipeMembreCree($membre, $mdp, true));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Email réinitialisation équipe non envoyé : ' . $e->getMessage());
        }

        return back()->with('success', "Mot de passe réinitialisé pour {$membre->pseudo}. Nouveau mot de passe temporaire envoyé par email.");
    }

    // Renvoyer les identifiants par email (regenere un mot de passe temporaire)
    public function renvoyerEmailEquipe(User $membre)
    {
        $this->exigerSuperAdmin();
        abort_unless($membre->estEquipe(), 404);

        $mdp = substr(bin2hex(random_bytes(6)), 0, 10);

        $membre->update([
            'mot_de_passe' => \Illuminate\Support\Facades\Hash::make($mdp),
            'must_change_password' => true,
        ]);

        try {
            Mail::to($membre->email)->send(new \App\Mail\EquipeMembreCree($membre, $mdp));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Email renvoi identifiants equipe non envoye : ' . $e->getMessage());
        }

        return back()->with('success', "Identifiants régénérés et envoyés à {$membre->email}.");
    }

    // Fiche detail d un membre equipe : infos, mini dashboard selon ses acces, role/acces modifiables, interventions
    public function voirMembreEquipe(User $membre)
    {
        $this->exigerSuperAdmin();
        abort_unless($membre->estEquipe(), 404);

        return view('superadmin.membre-equipe-show', [
            'membre' => $membre,
            'roleMembre' => $membre->roleEquipe(),
            'accesMembre' => $membre->accesEquipe(),
            'rolesEquipe' => User::ROLES_EQUIPE,
            'statsEquipe' => $this->statistiquesPour($membre),
            'interventions' => Log::where('details', 'like', '%"par_membre_id":'.$membre->id.'%')
                ->orderBy('created_at', 'desc')->limit(15)->get(),
        ]);
    }

    // Compteurs du mini dashboard d un membre, limites a ce qu il peut consulter
    private function statistiquesPour(User $membre): array
    {
        $stats = [];

        if ($membre->peut('organisateurs.consulter')) {
            $stats['organisateurs_attente'] = User::where('role', 'admin')->where('interne', false)
                ->whereIn('statut', ['en_attente', 'corrections_apportees'])->count();
        }
        if ($membre->peut('retraits.consulter')) {
            $stats['retraits_attente'] = Withdrawal::where('status', 'en_attente')->count();
            $stats['retraits_en_cours'] = Withdrawal::where('status', 'en_cours')->count();
        }
        if ($membre->peut('notifications.consulter')) {
            $stats['messages_non_lus'] = Message::where('lu', false)->whereNull('user_id')->count();
        }
        if ($membre->peut('support.consulter')) {
            $stats['tickets_incidents'] = Ticket::where('statut_paiement', 'en_attente')
                ->whereNotNull('fedapay_transaction_id')->count();
        }

        return $stats;
    }

    // Injecte l identite de l acteur dans les details de log quand c est un membre equipe
    private function avecActeur(array $details): array
    {
        /** @var User|null $acteur */
        $acteur = auth('superadmin')->user();

        if ($acteur && $acteur->estEquipe()) {
            $details['par_membre_id'] = $acteur->id;
            $details['par_membre_nom'] = trim($acteur->prenom.' '.$acteur->nom) ?: ($acteur->pseudo ?? 'Membre');
        }

        return $details;
    }

    public function supprimerMembreEquipe(User $membre)
    {
        $this->exigerSuperAdmin();
        abort_unless($membre->estEquipe(), 404);

        Log::create([
            'type_operation' => 'equipe_supprimee',
            'ticket_id' => null,
            'details' => [
                'membre_id' => $membre->id,
                'nom_complet' => $membre->prenom . ' ' . $membre->nom,
                'email' => $membre->email,
                'supprime_par' => auth('superadmin')->user()->email,
            ],
        ]);

        $membre->mettreALaCorbeille(auth('superadmin')->user()?->email);

        return back()->with('success', 'Membre supprime.');
    }

    // Premiere connexion d'un membre : definition obligatoire d'un mot de passe personnel
    public function premiereConnexion()
    {
        /** @var User|null $user */
        $user = auth('superadmin')->user();

        if (!$user) {
            return redirect()->route('equipe.login');
        }

        if (!$user->estEquipe()) {
            return redirect()->route($user->estSuperAdmin() ? 'superadmin.dashboard' : 'equipe.login');
        }

        if (!$user->must_change_password) {
            return redirect()->route('equipe.dashboard');
        }

        return view('superadmin.premiere-connexion', ['user' => $user]);
    }

    public function enregistrerPremiereConnexion(Request $request)
    {
        /** @var User|null $user */
        $user = auth('superadmin')->user();

        if (!$user || !$user->estEquipe()) {
            return redirect()->route('equipe.login');
        }

        $donnees = $request->validate([
            'mot_de_passe' => 'required|string|min:8|max:255|confirmed',
        ], [
            'mot_de_passe.required' => 'Le nouveau mot de passe est requis.',
            'mot_de_passe.min' => 'Le mot de passe doit contenir au moins 8 caracteres.',
            'mot_de_passe.confirmed' => 'Les deux mots de passe ne correspondent pas.',
        ]);

        if (\Illuminate\Support\Facades\Hash::check($donnees['mot_de_passe'], $user->mot_de_passe)) {
            return back()->withErrors(['mot_de_passe' => 'Le nouveau mot de passe doit etre different du mot de passe temporaire.']);
        }

        $user->update([
            'mot_de_passe' => \Illuminate\Support\Facades\Hash::make($donnees['mot_de_passe']),
            'must_change_password' => false,
        ]);

        return redirect()->route('equipe.dashboard')->with('success', 'Mot de passe defini avec succes. Bienvenue dans l\'equipe PaxEvent !');
    }

    // Mise à jour du profil super admin (nom, email, téléphone)
    public function updateParametresProfil(Request $request)
    {
        /** @var User|null $user */
        $user = auth('superadmin')->user();
        abort_unless($user instanceof User, 403);

        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'email' => 'required|email:filter|max:255|unique:users,email,'.$user->id,
            'telephone' => 'nullable|string|max:20',
        ], [
            'nom.required' => 'Le nom est obligatoire.',
            'email.required' => 'L\'email est obligatoire.',
            'email.email' => 'Le format de l\'email est invalide (pas d\'accent ni d\'espace).',
            'email.unique' => 'Cet email est déjà utilisé par un autre compte.',
        ]);

        $user->update($validated);

        return redirect()->route('superadmin.parametres')->with('success', 'Profil mis à jour avec succès.');
    }

    // Mise à jour des réseaux sociaux du super admin
    public function updateParametresReseaux(Request $request)
    {
        /** @var User|null $user */
        $user = auth('superadmin')->user();
        abort_unless($user instanceof User, 403);

        $validated = $request->validate([
            'facebook_url' => 'nullable|url|max:500',
            'instagram_url' => 'nullable|url|max:500',
            'tiktok_url' => 'nullable|url|max:500',
            'twitter_url' => 'nullable|url|max:500',
            'youtube_url' => 'nullable|url|max:500',
            'linkedin_url' => 'nullable|url|max:500',
            'website_url' => 'nullable|url|max:500',
        ], [
            'facebook_url.url' => 'L\'URL Facebook est invalide.',
            'instagram_url.url' => 'L\'URL Instagram est invalide.',
            'tiktok_url.url' => 'L\'URL TikTok est invalide.',
            'twitter_url.url' => 'L\'URL Twitter est invalide.',
            'youtube_url.url' => 'L\'URL YouTube est invalide.',
            'linkedin_url.url' => 'L\'URL LinkedIn est invalide.',
            'website_url.url' => 'L\'URL du site web est invalide.',
        ]);

        $user->update($validated);

        return redirect()->route('superadmin.parametres')->with('success', 'Réseaux sociaux mis à jour avec succès.');
    }

    // Mise à jour du suivi (GTM + pixels) injecté sur le site public
    public function updateParametresSuivi(Request $request)
    {
        $this->exigerSuperAdmin();

        $validated = $request->validate([
            'tracking_gtm_id' => 'nullable|string|max:40|regex:/^GTM-[A-Z0-9]{3,}$/',
            'tracking_meta_pixel_id' => 'nullable|string|max:40|regex:/^[0-9]{6,20}$/',
            'tracking_tiktok_pixel_id' => 'nullable|string|max:40',
        ], [
            'tracking_gtm_id.regex' => 'L\'ID GTM doit ressembler à GTM-XXXXXXX.',
            'tracking_meta_pixel_id.regex' => 'L\'ID Meta Pixel est une suite de chiffres.',
        ]);

        ParametreSite::definir($validated);

        return redirect()->route('superadmin.parametres')->with('success', 'Paramètres de suivi mis à jour avec succès.');
    }

    // Traçabilité des consentements cookies des visiteurs
    public function consentements(Request $request)
    {
        $query = $this->consentementsQuery($request);

        $consentements = $query->paginate(PerPage::resolve())->withQueryString();

        $stats = $this->statsConsentements($query);

        return view('superadmin.consentements', compact('consentements', 'stats'));
    }

    // Export CSV des consentements (tenant compte des filtres appliqués)
    public function consentementsExport(Request $request)
    {
        $consentements = $this->consentementsQuery($request)->limit(10000)->get();

        $filename = 'consentements-'.date('Y-m-d-Hi').'.csv';

        return response()->streamDownload(function () use ($consentements) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Date', 'Statut', 'Personne', 'Email', 'Session', 'Services acceptes',
                'Version politique', 'IP',
            ], ';', '"', '\\');

            foreach ($consentements as $c) {
                fputcsv($out, [
                    $this->neutraliserCelluleCsv($c->created_at?->format('d/m/Y H:i') ?? '-'),
                    $this->neutraliserCelluleCsv($c->statut),
                    $this->neutraliserCelluleCsv($c->user?->nom ?? ($c->user_id ? 'Compte #'.$c->user_id : 'Anonyme')),
                    $this->neutraliserCelluleCsv($c->user?->email ?? '-'),
                    $this->neutraliserCelluleCsv($c->session_id ?? '-'),
                    $this->neutraliserCelluleCsv(implode(', ', $c->services ?? []) ?: '-'),
                    $this->neutraliserCelluleCsv($c->version_politique ?? '-'),
                    $this->neutraliserCelluleCsv($c->ip_visiteur ?? '-'),
                ], ';', '"', '\\');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Requête commune (filtres recherche, statut, période) à la liste, aux stats et à l'export
    private function consentementsQuery(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        $query = Consentement::with('user');

        if ($request->filled('statut')) {
            $query->where('statut', $request->input('statut'));
        }

        if ($request->filled('debut')) {
            $query->whereDate('created_at', '>=', $request->input('debut'));
        }

        if ($request->filled('fin')) {
            $query->whereDate('created_at', '<=', $request->input('fin'));
        }

        if ($request->filled('q')) {
            $q = $request->input('q');
            $users = User::where('email', 'like', "%{$q}%")->orWhere('nom', 'like', "%{$q}%")->pluck('id');
            $query->where(function ($sub) use ($q, $users) {
                $sub->whereIn('user_id', $users)
                    ->orWhere('ip_visiteur', 'like', "%{$q}%")
                    ->orWhere('session_id', 'like', "%{$q}%");
            });
        }

        return $query->latest();
    }

    // Statistiques agrégées sur la requête filtrée (KPI + graphes)
    private function statsConsentements($query): array
    {
        $total = (clone $query)->count();
        $acceptes = (clone $query)->where('statut', 'accepte')->count();
        $refuses = (clone $query)->where('statut', 'refuse')->count();
        $personnalises = (clone $query)->where('statut', 'personnalise')->count();
        $connectes = (clone $query)->whereNotNull('user_id')->count();

        // Évolution quotidienne (décisions totales vs acceptées)
        $parJour = (clone $query)
            ->selectRaw('DATE(created_at) as jour, statut, COUNT(*) as n')
            ->groupBy('jour', 'statut')
            ->orderBy('jour')
            ->get();

        $evolution = $parJour->groupBy('jour')->map(function ($g) {
            return [
                'jour' => \Carbon\Carbon::parse($g->first()->jour)->format('d/m'),
                'total' => (int) $g->sum('n'),
                'accepte' => (int) $g->where('statut', 'accepte')->sum('n'),
            ];
        })->values();

        // Répartition par version de politique
        $parVersion = (clone $query)
            ->selectRaw('COALESCE(version_politique, \'—\') as version, COUNT(*) as n')
            ->groupBy('version_politique')
            ->orderByDesc('n')
            ->get()
            ->map(fn ($v) => ['version' => $v->version, 'n' => (int) $v->n]);

        // Fréquence des services acceptés (sur un échantillon récent pour la performance)
        $services = collect((clone $query)->select('services')->limit(10000)->get()->pluck('services')->flatten()->filter())
            ->countBy()
            ->sortDesc()
            ->take(6)
            ->map(fn ($n, $cle) => ['service' => $cle, 'n' => (int) $n])
            ->values();

        return [
            'total' => $total,
            'acceptes' => $acceptes,
            'refuses' => $refuses,
            'personnalises' => $personnalises,
            'connectes' => $connectes,
            'anonymes' => max(0, $total - $connectes),
            'taux_acceptation' => $total > 0 ? round($acceptes / $total * 100, 1) : 0,
            'evolution' => $evolution,
            'par_version' => $parVersion,
            'services' => $services,
        ];
    }

    // Journal général de toutes les opérations, toutes organisations confondues
    public function logsSysteme(Request $request)
    {
        $type = $request->input('type');
        $q = $request->input('q');
        $periode = $request->input('periode', '30');
        $startDate = $this->getStartDateLogs($periode);

        $query = Log::with('ticket.evenement')
            ->where('created_at', '>=', $startDate);

        $types = $this->typesJournal();
        $categorie = $request->input('categorie');

        if ($type) {
            $query->where('type_operation', $type);
        } elseif (in_array($categorie, ['billetterie', 'administration'], true)) {
            $typesAdmin = array_keys(array_filter($types, fn ($t) => $t['groupe'] === 'administration'));
            $categorie === 'administration'
                ? $query->whereIn('type_operation', $typesAdmin)
                : $query->whereNotIn('type_operation', $typesAdmin);
        }

        if ($q) {
            $query->where(function ($sub) use ($q) {
                $sub->whereHas('ticket', function ($t) use ($q) {
                    $t->where('nom_acheteur', 'like', '%'.$q.'%')
                        ->orWhere('email_acheteur', 'like', '%'.$q.'%')
                        ->orWhere('code_unique', 'like', '%'.$q.'%');
                })->orWhere('ip', 'like', '%'.$q.'%')
                    ->orWhere('details', 'like', '%'.$q.'%')
                    ->orWhere('details', 'like', '%'.trim(json_encode($q), '"').'%');
            });
        }

        $logs = $query->orderByDesc('created_at')->paginate(PerPage::resolve())->withQueryString();

        $base = Log::where('created_at', '>=', $startDate);
        $clone = fn () => clone $base;
        $stats = [
            'total' => $clone()->count(),
            'achats' => $clone()->where('type_operation', 'achat')->count(),
            'envois' => $clone()->where('type_operation', 'envoi')->count(),
            'scans' => $clone()->where('type_operation', 'scan')->count(),
            'echecs' => $clone()->where('type_operation', 'echec_paiement')->count(),
        ];

        $typesAdmin = array_keys(array_filter($types, fn ($t) => $t['groupe'] === 'administration'));
        $stats['admin'] = $clone()->whereIn('type_operation', $typesAdmin)->count();

        return view('superadmin.logs', compact('logs', 'stats', 'types', 'type', 'q', 'periode', 'categorie'));
    }

    // Types d'opérations du journal général, regroupés en billetterie / administration
    private function typesJournal(): array
    {
        $b = fn ($label, $color) => ['label' => $label, 'color' => $color, 'groupe' => 'billetterie'];
        $a = fn ($label, $color) => ['label' => $label, 'color' => $color, 'groupe' => 'administration'];

        return [
            'achat' => $b('Achat', 'var(--sa-primary)'),
            'envoi' => $b('Envoi ticket', 'var(--sa-success)'),
            'scan' => $b('Scan', 'var(--sa-primary)'),
            'recuperation' => $b('Récupération', 'var(--sa-warning)'),
            'paiement' => $b('Suivi paiement', 'var(--sa-primary)'),
            'echec_paiement' => $b('Paiement échoué', 'var(--sa-danger)'),
            'erreur_paiement' => $b('Anomalie paiement', 'var(--sa-danger)'),
            'reconciliation' => $b('Réconciliation', 'var(--sa-warning)'),
            'remboursement' => $b('Remboursement', 'var(--sa-warning)'),
            'code_promo' => $b('Code promo', 'var(--sa-success)'),
            'lot_physique' => $b('Lot physique', 'var(--sa-primary)'),
            'lot_physique_auto' => $b('Lot physique auto', 'var(--sa-primary)'),
            'lot_evenement_interne' => $b('Lot événement interne', 'var(--sa-primary)'),

            'organisateur_supprime' => $a('Organisateur mis à la corbeille', 'var(--sa-danger)'),
            'organisateur_restaure' => $a('Organisateur restauré', 'var(--sa-success)'),
            'organisateur_supprime_definitivement' => $a('Organisateur supprimé définitivement', 'var(--sa-danger)'),
            'organisateur_approuve' => $a('Organisateur approuvé', 'var(--sa-success)'),
            'organisateur_rejete' => $a('Organisateur rejeté', 'var(--sa-danger)'),
            'organisateur_suspendu' => $a('Organisateur suspendu', 'var(--sa-danger)'),
            'organisateur_reactive' => $a('Organisateur réactivé', 'var(--sa-success)'),
            'organisateur_corrections' => $a('Corrections demandées', 'var(--sa-warning)'),
            'organisateur_cree_par_paxevent' => $a('Organisateur créé par PaxEvent', 'var(--sa-primary)'),
            'gestion_organisateur' => $a('Gestion organisateur', 'var(--sa-primary)'),
            'mandat_gestion' => $a('Mandat de gestion', 'var(--sa-primary)'),
            'email_organisateur' => $a('Email organisateur', 'var(--sa-primary)'),
            'evenement_annule' => $a('Événement annulé', 'var(--sa-danger)'),
            'retrait_approuve' => $a('Retrait approuvé', 'var(--sa-success)'),
            'retrait_confirme' => $a('Retrait confirmé', 'var(--sa-success)'),
            'retrait_rejete' => $a('Retrait rejeté', 'var(--sa-danger)'),
            'demande_modification_tarif_approuve' => $a('Tarif modifié (approuvé)', 'var(--sa-success)'),
            'demande_modification_tarif_refuse' => $a('Modif. tarif refusée', 'var(--sa-danger)'),
            'ajustement' => $a('Ajustement', 'var(--sa-warning)'),
            'lot_physique_transmis' => $a('Lot physique transmis', 'var(--sa-primary)'),
            'lot_physique_annulation' => $a('Lot physique annulé', 'var(--sa-danger)'),
            'lot_physique_supprime' => $a('Lot physique supprimé', 'var(--sa-danger)'),
            'lot_physique_ticket_supprime' => $a('Ticket physique supprimé', 'var(--sa-danger)'),
            'equipe_ajoutee' => $a('Membre équipe ajouté', 'var(--sa-success)'),
            'equipe_roles_modifies' => $a('Rôles équipe modifiés', 'var(--sa-warning)'),
            'equipe_statut_modifie' => $a('Statut équipe modifié', 'var(--sa-warning)'),
            'equipe_supprimee' => $a('Membre équipe supprimé', 'var(--sa-danger)'),
            'notification_repondue' => $a('Notification répondue', 'var(--sa-primary)'),
            'newsletter' => $a('Newsletter', 'var(--sa-primary)'),
        ];
    }

    // Début de la période retenue pour le journal
    private function getStartDateLogs(string $periode): Carbon
    {
        return match ($periode) {
            '7' => now()->copy()->subDays(7),
            '30' => now()->copy()->subDays(30),
            '90' => now()->copy()->subDays(90),
            'annee' => now()->copy()->startOfYear(),
            default => now()->copy()->subYears(10),
        };
    }

    // Page de modération des événements annulés
    public function moderation()
    {
        $evenementsSuspendus = Evenement::where('statut', 'annulé')->with('user')->paginate(PerPage::resolve());

        return view('superadmin.moderation', compact('evenementsSuspendus'));
    }

    // Suspend un événement (passe en annulé)
    public function suspendreEvenement(Evenement $evenement)
    {
        $evenement->update(['statut' => 'annulé']); // Annule l'événement
        Log::create([ // Log de modération
            'type_operation' => 'evenement_annule',
            'ticket_id' => null,
            'details' => ['evenement_id' => $evenement->id, 'titre' => $evenement->titre, 'par' => auth('superadmin')->user()->email],
            'ip' => request()->ip(),
        ]);

        return back()->with('success', 'Evenement suspendu.');
    }

    // Masque un événement (passe en brouillon)
    public function masquerEvenement(Evenement $evenement)
    {
        $evenement->update(['statut' => 'brouillon']);

        return back()->with('success', 'Evenement masque.');
    }

    // Supprime définitivement un événement
    public function supprimerEvenement(Evenement $evenement)
    {
        $evenement->delete();

        return back()->with('success', 'Evenement supprime.');
    }

    // Remet en avant un événement (passe en publié)
    public function mettreEnAvant(Evenement $evenement)
    {
        $evenement->update(['statut' => 'publié']);

        return back()->with('success', 'Evenement mis en avant.');
    }

    // Bascule un événement dans la zone "à la une" du site public
    public function toggleALaUne(Evenement $evenement)
    {
        $aLaUne = ! $evenement->a_la_une;

        // Un événement terminé ne peut plus être mis à la une (le retirer reste possible)
        if ($aLaUne && $evenement->evenementPasse()) {
            return back()->with('error', 'Cet événement est terminé : il ne peut plus être mis à la une.');
        }

        $update = ['a_la_une' => $aLaUne];

        if ($aLaUne && $evenement->a_la_une_ordre === 0) {
            $update['a_la_une_ordre'] = (int) Evenement::where('a_la_une', true)->max('a_la_une_ordre') + 1;
        }

        $evenement->update($update);

        return back()->with('success', $aLaUne
            ? "{$evenement->titre} est maintenant à la une."
            : "{$evenement->titre} a été retiré de la une.");
    }

    // Déplace un événement à la une dans l'ordre d'affichage (haut/bas)
    public function ordreALaUne(Evenement $evenement, string $direction)
    {
        $direction = $direction === 'haut' ? 'haut' : 'bas';

        $liste = Evenement::where('a_la_une', true)
            ->orderBy('a_la_une_ordre')
            ->orderBy('id')
            ->get();

        $index = $liste->search(fn ($e) => $e->id === $evenement->id);
        if ($index === false) {
            return back();
        }

        $swap = $direction === 'haut' ? $index - 1 : $index + 1;
        if (! isset($liste[$swap])) {
            return back(); // Déjà en premier/dernier
        }

        $courant = $liste[$index];
        $voisin = $liste[$swap];

        $ordreCourant = $courant->a_la_une_ordre;
        $ordreVoisin = $voisin->a_la_une_ordre;

        $courant->update(['a_la_une_ordre' => $ordreVoisin]);
        $voisin->update(['a_la_une_ordre' => $ordreCourant]);

        return back()->with('success', 'Ordre de la une mis à jour.');
    }

    // Page événement : regroupe les contrôles, les infos et les actions
    public function voirEvenement(Evenement $evenement)
    {
        $evenement->load('user', 'tarifs', 'dates');
        $evenement->loadCount([
            'tickets as tickets_vendus' => fn ($q) => $q->where('statut_paiement', 'payé'),
            'tickets as tickets_scannes_count' => fn ($q) => $q->where('utilise', true),
        ]);
        $evenement->loadSum(['tickets as recettes' => fn ($q) => $q->where('statut_paiement', 'payé')], 'montant');

        $ticketsQuery = Ticket::where('evenement_id', $evenement->id)->where('statut_paiement', 'payé');
        $mobileRecettes = (clone $ticketsQuery)->whereNotIn('methode_paiement', ['cash', 'especes'])->sum('montant');
        $cashRecettes = (clone $ticketsQuery)->whereIn('methode_paiement', ['cash', 'especes'])->sum('montant');
        $mobileVentes = (clone $ticketsQuery)->whereNotIn('methode_paiement', ['cash', 'especes'])->count();
        $cashVentes = (clone $ticketsQuery)->whereIn('methode_paiement', ['cash', 'especes'])->count();

        $commissionPct = \App\Services\CommissionAcheteur::taux();
        $ticketsCommission = Ticket::where('evenement_id', $evenement->id)->where('statut_paiement', 'payé')
            ->with('evenement')
            ->get(['evenement_id', 'montant', 'cashback_montant', 'affiliation_pourcentage', 'methode_paiement', 'source']);
        $commissionOrganisateur = \App\Services\CommissionAcheteur::surCollectionOrganisateur($ticketsCommission)
            + \App\Services\CommissionAcheteur::conserveeSurRembourses(collect([$evenement]))->sum();
        $commission = \App\Services\CommissionAcheteur::surCollection($ticketsCommission) + $commissionOrganisateur;
        $recettesNettes = ($evenement->recettes ?? 0) - $commissionOrganisateur;

        // Derniers billets VENDUS : uniquement les paiements réussis (les
        // paiements échoués ou abandonnés n'apparaissent pas). Les billets des
        // lots physiques sont exclus (planches générées, pas des ventes).
        $tickets = Ticket::where('evenement_id', $evenement->id)
            ->where('statut_paiement', 'payé')
            ->whereNull('lot_physique_id')
            ->where(fn ($q) => $q->whereNull('source')->orWhere('source', '!=', 'physique'))
            ->with('tarif')
            ->latest('date_achat')
            ->limit(20)
            ->get();
        $ticketsScannes = $evenement->tickets_scannes_count ?? 0;

        $agentsScanList = Agent::where('evenement_id', $evenement->id)->orderBy('nom')->get();
        $agentsVenteList = AgentVente::where('evenement_id', $evenement->id)->orderBy('nom')->get();
        $agentsScan = $agentsScanList->count();
        $agentsVente = $agentsVenteList->count();

        $ventesParTarif = Ticket::where('evenement_id', $evenement->id)
            ->where('statut_paiement', 'payé')
            ->selectRaw('tarif_id, COUNT(*) as nb, COALESCE(SUM(montant),0) as total')
            ->groupBy('tarif_id')
            ->get();
        $tarifsMap = $evenement->tarifs->keyBy('id');

        $liensAffiliation = AffiliateEventLink::where('evenement_id', $evenement->id)
            ->with('affiliate')
            ->latest()
            ->get();

        $ventesParLien = AffiliateCommission::where('evenement_id', $evenement->id)
            ->where('type', AffiliateCommission::TYPE_CO_PARRAINAGE)
            ->where('statut', '!=', 'annule')
            ->whereNotNull('affiliate_event_link_id')
            ->selectRaw('affiliate_event_link_id, COUNT(DISTINCT ticket_id) as ventes, COALESCE(SUM(montant),0) as commissions')
            ->groupBy('affiliate_event_link_id')
            ->get()
            ->keyBy('affiliate_event_link_id');

        $affiliationStats = [
            'actif' => (bool) $evenement->co_parrainage_actif,
            'pourcentage' => $evenement->co_parrainage_pourcentage,
            'affilies' => $liensAffiliation->pluck('affiliate_id')->unique()->count(),
            'liens' => $liensAffiliation->count(),
            'liens_actifs' => $liensAffiliation->where('actif', true)->count(),
            'clics' => (int) $liensAffiliation->sum('clics'),
            'ventes' => (int) AffiliateCommission::where('evenement_id', $evenement->id)
                ->where('type', AffiliateCommission::TYPE_CO_PARRAINAGE)
                ->where('statut', '!=', 'annule')
                ->whereNotNull('ticket_id')
                ->distinct('ticket_id')
                ->count('ticket_id'),
            'commissions' => (float) AffiliateCommission::where('evenement_id', $evenement->id)
                ->where('type', AffiliateCommission::TYPE_CO_PARRAINAGE)
                ->where('statut', '!=', 'annule')
                ->sum('montant'),
            'en_attente' => (float) AffiliateCommission::where('evenement_id', $evenement->id)
                ->where('type', AffiliateCommission::TYPE_CO_PARRAINAGE)
                ->where('statut', 'en_attente')
                ->sum('montant'),
        ];

        $dernieresCommissionsAffiliation = AffiliateCommission::where('evenement_id', $evenement->id)
            ->with(['affiliate', 'ticket'])
            ->latest()
            ->limit(15)
            ->get();

        $ticketsEnAttente = Ticket::where('evenement_id', $evenement->id)->where('statut_paiement', 'en_attente')->count();
        $incidentsSupport = Ticket::where('evenement_id', $evenement->id)
            ->where('statut_paiement', 'en_attente')
            ->whereNotNull('fedapay_transaction_id')
            ->count();

        $historique = $this->historiqueAjustements('evenement', $evenement->id);

        // En ligne, espèces et physiques séparés, puis total et commissions
        $bilan = app(\App\Services\BilanFinancier::class)->pourEvenements(collect([$evenement]));

        return view('superadmin.evenement-show', compact(
            'bilan', 'evenement', 'mobileRecettes', 'cashRecettes', 'mobileVentes', 'cashVentes',
            'commissionPct', 'commission', 'recettesNettes',
            'tickets', 'ticketsScannes', 'agentsScan', 'agentsVente',
            'agentsScanList', 'agentsVenteList',
            'ventesParTarif', 'tarifsMap',
            'liensAffiliation', 'ventesParLien', 'affiliationStats', 'dernieresCommissionsAffiliation',
            'ticketsEnAttente', 'incidentsSupport',
            'historique'
        ));
    }

    // Met à jour les contrôles spécifiques d'un événement (ventes espèces + commission + agents de vente et de scan)
    public function updateControlesEvenement(Request $request, Evenement $evenement)
    {
        $validated = $request->validate([
            'ventes_especes' => 'nullable|in:toujours,jamais',
            'commission_pourcentage' => 'nullable|numeric|min:0|max:5',
            'max_agents_vente' => 'nullable|integer|in:0,5,10',
            'max_agents_scan' => 'nullable|integer|in:0,5,10',
        ]);

        $nouveau = $this->normaliserControles($validated);
        $nouveau['max_agents_vente'] = (isset($validated['max_agents_vente']) && $validated['max_agents_vente'] !== '')
            ? (int) $validated['max_agents_vente']
            : null;
        $nouveau['max_agents_scan'] = (isset($validated['max_agents_scan']) && $validated['max_agents_scan'] !== '')
            ? (int) $validated['max_agents_scan']
            : null;
        $ancien = [
            'ventes_especes' => $evenement->ventes_especes,
            'commission_pourcentage' => $evenement->commission_pourcentage,
            'max_agents_vente' => $evenement->max_agents_vente,
            'max_agents_scan' => $evenement->max_agents_scan,
        ];

        $evenement->update($nouveau);
        $this->logAjustement('evenement', [
            'evenement_id' => $evenement->id,
            'evenement_titre' => $evenement->titre,
            'ancien' => $ancien,
            'nouveau' => $nouveau,
        ]);
        if ($nouveau['commission_pourcentage'] !== $ancien['commission_pourcentage']) {
            $this->notifierCommission($evenement->user, $evenement, $ancien['commission_pourcentage'], $nouveau['commission_pourcentage']);
        }

        return back()->with('success', "Contrôles de l'événement mis à jour.");
    }

    // Met à jour les contrôles spécifiques d'un organisateur (ventes espèces + commission)
    public function updateControlesOrganisateur(Request $request, User $user)
    {
        $validated = $request->validate([
            'ventes_especes' => 'nullable|in:toujours,jamais',
            'commission_pourcentage' => 'nullable|numeric|min:0|max:5',
        ]);

        $nouveau = $this->normaliserControles($validated);
        $ancien = [
            'ventes_especes' => $user->ventes_especes,
            'commission_pourcentage' => $user->commission_pourcentage,
        ];

        $user->update($nouveau);
        $this->logAjustement('organisateur', [
            'organisateur_id' => $user->id,
            'organisateur_nom' => $user->nom,
            'ancien' => $ancien,
            'nouveau' => $nouveau,
        ]);
        if ($nouveau['commission_pourcentage'] !== $ancien['commission_pourcentage']) {
            $this->notifierCommission($user, null, $ancien['commission_pourcentage'], $nouveau['commission_pourcentage']);
        }

        return back()->with('success', "Contrôles de l'organisateur mis à jour.");
    }

    // Attribue à un organisateur un nombre d'agents scan + vente (dashboard complet ou événement précis)
    public function attribuerAgents(Request $request, User $user)
    {
        if ($user->role !== 'admin') {
            abort(404);
        }

        $validated = $request->validate([
            'portee' => 'required|in:dashboard,evenement',
            'evenement_id' => 'nullable|integer',
            'nb_agents_scan' => 'required|integer|min:0',
            'nb_agents_vente' => 'required|integer|min:0',
        ]);

        $evenementId = null;
        if ($validated['portee'] === 'evenement') {
            $evenement = Evenement::where('user_id', $user->id)->findOrFail($validated['evenement_id']);
            $evenementId = $evenement->id;
        }

        AttributionAgent::updateOrCreate(
            ['user_id' => $user->id, 'evenement_id' => $evenementId],
            [
                'nb_agents_scan' => (int) $validated['nb_agents_scan'],
                'nb_agents_vente' => (int) $validated['nb_agents_vente'],
            ]
        );

        $portee = $evenementId ? "sur l'événement « {$evenement->titre} »" : 'sur tout le dashboard';

        return back()->with('success', "Attribution d'agents mise à jour ({$portee}).");
    }

    // Supprime une attribution d'agents
    public function supprimerAttribution(AttributionAgent $attribution)
    {
        $attribution->delete();

        return back()->with('success', 'Attribution supprimée.');
    }

    // Politique de vente espèces avec portée (dashboard = tous les événements, evenement = événement précis)
    public function definirVenteEspeces(Request $request, User $user)
    {
        if ($user->role !== 'admin') {
            abort(404);
        }

        $validated = $request->validate([
            'portee' => 'required|in:dashboard,evenement',
            'evenement_id' => 'nullable|integer',
            'ventes_especes' => 'required|in:auto,toujours,jamais',
        ]);

        $valeur = $validated['ventes_especes'] === 'auto' ? null : $validated['ventes_especes'];

        if ($validated['portee'] === 'evenement') {
            $evenement = Evenement::where('user_id', $user->id)->findOrFail($validated['evenement_id']);
            $ancien = $evenement->ventes_especes;
            $evenement->update(['ventes_especes' => $valeur]);
            $this->logAjustement('evenement', [
                'evenement_id' => $evenement->id,
                'evenement_titre' => $evenement->titre,
                'ancien' => ['ventes_especes' => $ancien],
                'nouveau' => ['ventes_especes' => $valeur],
            ]);

            return back()->with('success', "Ventes espèces mises à jour sur « {$evenement->titre} ».");
        }

        $ancien = $user->ventes_especes;
        $user->update(['ventes_especes' => $valeur]);
        $this->logAjustement('organisateur', [
            'organisateur_id' => $user->id,
            'organisateur_nom' => $user->nom,
            'ancien' => ['ventes_especes' => $ancien],
            'nouveau' => ['ventes_especes' => $valeur],
        ]);

        return back()->with('success', 'Ventes espèces mises à jour pour tout le dashboard.');
    }

    // Pourcentage de commission avec portée (dashboard = tous les événements, evenement = événement précis)
    public function definirCommission(Request $request, User $user)
    {
        if ($user->role !== 'admin') {
            abort(404);
        }

        $validated = $request->validate([
            'portee' => 'required|in:dashboard,evenement',
            'evenement_id' => 'nullable|integer',
            'commission_pourcentage' => 'nullable|numeric|min:0|max:5',
        ]);

        $valeur = (isset($validated['commission_pourcentage']) && $validated['commission_pourcentage'] !== '')
            ? (float) $validated['commission_pourcentage']
            : null;

        if ($validated['portee'] === 'evenement') {
            $evenement = Evenement::where('user_id', $user->id)->findOrFail($validated['evenement_id']);
            $ancien = $evenement->commission_pourcentage;
            $evenement->update(['commission_pourcentage' => $valeur]);
            $this->logAjustement('evenement', [
                'evenement_id' => $evenement->id,
                'evenement_titre' => $evenement->titre,
                'ancien' => ['commission_pourcentage' => $ancien],
                'nouveau' => ['commission_pourcentage' => $valeur],
            ]);
            $this->notifierCommission($user, $evenement, $ancien, $valeur);

            return back()->with('success', "Commission mise à jour sur « {$evenement->titre} ».");
        }

        $ancien = $user->commission_pourcentage;
        $user->update(['commission_pourcentage' => $valeur]);
        $this->logAjustement('organisateur', [
            'organisateur_id' => $user->id,
            'organisateur_nom' => $user->nom,
            'ancien' => ['commission_pourcentage' => $ancien],
            'nouveau' => ['commission_pourcentage' => $valeur],
        ]);
        $this->notifierCommission($user, null, $ancien, $valeur);

        return back()->with('success', 'Commission mise à jour pour tout le dashboard.');
    }

    public function definirCommissionPhysique(Request $request, User $user)
    {
        if ($user->role !== 'admin') {
            abort(404);
        }

        $validated = $request->validate([
            'commission_physique' => 'nullable|numeric|min:0|max:100',
        ]);

        $valeur = isset($validated['commission_physique']) && $validated['commission_physique'] !== ''
            ? (float) $validated['commission_physique']
            : null;
        $ancien = $user->commission_physique;

        $user->update(['commission_physique' => $valeur]);
        $this->logAjustement('organisateur', [
            'organisateur_id' => $user->id,
            'organisateur_nom' => $user->nom,
            'ancien' => ['commission_physique' => $ancien],
            'nouveau' => ['commission_physique' => $valeur],
        ]);

        return back()->with('success', 'Commission des tickets physiques mise à jour pour cet organisateur.');
    }

    // Notifie l'organisateur d'un changement de commission (ou réduction)
    protected function notifierCommission(User $user, ?Evenement $evenement, $ancien, $nouveau): void
    {
        $cible = $evenement ? " pour l'événement « {$evenement->titre} »" : ' pour tous vos événements';
        $ancienVal = is_null($ancien) ? 'par défaut' : round((float) $ancien, 1).' %';
        $nouveauVal = is_null($nouveau) ? 'valeur par défaut' : round((float) $nouveau, 1).' %';

        $verbe = (is_null($nouveau) || is_null($ancien)) ? 'mise à jour' : ((float) $nouveau < (float) $ancien ? 'réduite' : 'mise à jour');
        $objet = 'Votre commission a été '.$verbe;
        $message = "Bonjour {$user->nom},\n\n"
            ."Votre commission a été modifiée{$cible} : elle passe de {$ancienVal} à {$nouveauVal}.\n\n"
            .'Pour toute question, contactez le support PaxEvent.';

        $this->notifierOrganisateur($user, $objet, $message, $evenement?->id);
    }

    // Réinitialise un contrôle (ventes espèces ou commission) pour le dashboard ou un événement
    public function reinitialiserControle(Request $request, User $user)
    {
        if ($user->role !== 'admin') {
            abort(404);
        }

        $validated = $request->validate([
            'champ' => 'required|in:ventes_especes,commission_pourcentage',
            'niveau' => 'required|in:dashboard,evenement',
            'evenement_id' => 'nullable|integer',
        ]);

        if ($validated['niveau'] === 'evenement') {
            $evenement = Evenement::where('user_id', $user->id)->findOrFail($validated['evenement_id']);
            $ancien = $evenement->{$validated['champ']};
            $evenement->update([$validated['champ'] => null]);
            $this->logAjustement('evenement', [
                'evenement_id' => $evenement->id,
                'evenement_titre' => $evenement->titre,
                'ancien' => [$validated['champ'] => $ancien],
                'nouveau' => [$validated['champ'] => null],
            ]);
            if ($validated['champ'] === 'commission_pourcentage') {
                $this->notifierCommission($user, $evenement, $ancien, null);
            }

            return back()->with('success', "Réinitialisé sur « {$evenement->titre} » (valeur par défaut).");
        }

        $ancien = $user->{$validated['champ']};
        $user->update([$validated['champ'] => null]);
        $this->logAjustement('organisateur', [
            'organisateur_id' => $user->id,
            'organisateur_nom' => $user->nom,
            'ancien' => [$validated['champ'] => $ancien],
            'nouveau' => [$validated['champ'] => null],
        ]);
        if ($validated['champ'] === 'commission_pourcentage') {
            $this->notifierCommission($user, null, $ancien, null);
        }

        return back()->with('success', 'Réinitialisé pour tout le dashboard (valeur par défaut).');
    }

    // Convertit les valeurs du formulaire (champ vide = héritage / défaut)
    protected function normaliserControles(array $validated): array
    {
        return [
            'ventes_especes' => $validated['ventes_especes'] ?? null,
            'commission_pourcentage' => (isset($validated['commission_pourcentage']) && $validated['commission_pourcentage'] !== '')
                ? (float) $validated['commission_pourcentage']
                : null,
        ];
    }

    // Enregistre un changement de taux/statut dans l'historique
    protected function logAjustement(string $niveau, array $details): void
    {
        Log::create([
            'type_operation' => 'ajustement',
            'ticket_id' => null,
            'details' => array_merge([
                'niveau' => $niveau,
                'par' => auth('superadmin')->user()?->email ?? 'superadmin',
            ], $details),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    // Notifie l'organisateur dans son espace (message affiché sur le dashboard)
    protected function notifierOrganisateur(User $user, string $objet, string $message, ?int $evenementId = null): void
    {
        Message::create([
            'user_id' => $user->id,
            'evenement_id' => $evenementId,
            'nom_complet' => $user->nom,
            'email' => $user->email,
            'objet' => $objet,
            'message' => $message,
            'lu' => false,
        ]);
    }

    // Historique paginé des ajustements (et annulations) pour un événement ou un organisateur
    protected function historiqueAjustements(string $niveau, int $id, ?int $perPage = null)
    {
        $perPage = $perPage ?? PerPage::resolve();
        $logs = Log::where('ticket_id', null)
            ->whereIn('type_operation', ['ajustement', 'evenement_annule'])
            ->orderByDesc('created_at')
            ->limit(500)
            ->get()
            ->filter(function ($log) use ($niveau, $id) {
                $details = $log->details ?? [];
                if (($details['niveau'] ?? null) === $niveau) {
                    return (int) ($details[$niveau.'_id'] ?? 0) === $id;
                }
                if ($niveau === 'evenement' && $log->type_operation === 'evenement_annule') {
                    return (int) ($details['evenement_id'] ?? 0) === $id;
                }

                return false;
            })
            ->values();

        $pageName = 'historique';
        $page = LengthAwarePaginator::resolveCurrentPage($pageName);
        $items = $logs->forPage($page, $perPage)->values();

        return (new LengthAwarePaginator($items, $logs->count(), $perPage, $page, [
            'path' => request()->url(),
        ]))->withQueryString()->setPageName($pageName);
    }

    // Suspend un organisateur et annule tous ses événements publiés
    public function suspendreOrganisateur(User $user)
    {
        $user->update(['statut' => 'bloque']); // Bloque le compte
        $evenements = $user->evenements()->where('statut', 'publié')->update(['statut' => 'annulé']); // Annule les événements
        Log::create([ // Log de modération
            'type_operation' => 'organisateur_suspendu',
            'ticket_id' => null,
            'details' => $this->avecActeur(['user_id' => $user->id, 'email' => $user->email, 'evenements_annules' => $evenements]),
            'ip' => request()->ip(),
        ]);

        return back()->with('success', 'Organisateur suspendu et ses evenements annules.');
    }

    // Réactive un organisateur bloqué ou rejeté (restaure les événements annulés par la suspension)
    public function reactiverOrganisateur(User $user)
    {
        if ($user->role !== 'admin' || ! in_array($user->statut, ['bloque', 'rejete'])) {
            return back()->with('error', 'Action non autorisée.');
        }

        $etaitBloque = $user->statut === 'bloque';
        $user->update(['statut' => 'actif']);

        $evenements = 0;
        if ($etaitBloque) {
            $evenements = $user->evenements()->where('statut', 'annulé')->update(['statut' => 'publié']);
        }

        Log::create([
            'type_operation' => 'organisateur_reactive',
            'ticket_id' => null,
            'details' => $this->avecActeur(['user_id' => $user->id, 'email' => $user->email, 'evenements_restaures' => $evenements]),
            'ip' => request()->ip(),
        ]);

        return back()->with('success', $etaitBloque
            ? 'Organisateur réactivé et ses événements annulés republiés.'
            : "Organisateur {$user->nom} réactivé.");
    }

    // Crée un compte organisateur directement depuis le super admin
    public function creerOrganisateur(Request $request)
    {
        $data = $request->validate([
            'nom' => 'required|string|max:255',
            'email' => 'required|email:filter|unique:users',
            'mot_de_passe' => 'required|string|min:8|max:255',
            'telephone' => 'nullable|string|max:20',
        ]);
        $data['mot_de_passe'] = bcrypt($data['mot_de_passe']);
        $data['role'] = 'admin';
        // Le profil (type, documents, signature) se complète ensuite via « Gérer »,
        // ce qui finalise le compte et génère le contrat.
        $data['statut'] = 'incomplet';
        $data['cree_par_paxevent'] = true;
        $organisateur = User::create($data);

        // L'organisateur ne gère pas son compte : l'autorisation est accordée dès la création.
        app(\App\Services\MandatGestionService::class)->accorder(
            $organisateur, 'creation_paxevent', auth('superadmin')->user()->email, request()->ip()
        );

        Log::create([
            'type_operation' => 'organisateur_cree_par_paxevent',
            'ticket_id' => null,
            'details' => $this->avecActeur(['user_id' => $organisateur->id, 'email' => $organisateur->email]),
            'ip' => request()->ip(),
        ]);

        return redirect()->route('superadmin.organisateurs.voir', $organisateur)
            ->with('success', 'Compte créé. Cliquez sur « Gérer l\'organisateur » pour compléter son profil et générer son contrat.');
    }

    // Approuve un organisateur et lui envoie un email de confirmation
    public function approuverOrganisateur(User $user)
    {
        if ($user->role !== 'admin' || ! in_array($user->statut, ['en_attente', 'incomplet', 'corrections_demandees', 'corrections_apportees'])) {
            return back()->with('error', 'Action non autorisée.'); // Statut inapproprié
        }

        $user->update(['statut' => 'actif']); // Active le compte

        // Le contrat est toujours généré et figé à l'approbation.
        try {
            app(ContratService::class)->figer($user);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Contrat non figé pour l\'organisateur '.$user->id.' : '.$e->getMessage());
        }

        try {
            Mail::to($user->email)->queue(new RegistrationApproved($user)); // Notification email
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Email approbation organisateur non envoyé : ' . $e->getMessage());
        }

        Log::create([ // Log d'action
            'type_operation' => 'organisateur_approuve',
            'ticket_id' => null,
            'details' => $this->avecActeur(['user_id' => $user->id, 'email' => $user->email]),
            'ip' => request()->ip(),
        ]);

        return back()->with('success', "Organisateur {$user->nom} approuvé. Un email de confirmation a été envoyé.");
    }

    // Rejette un organisateur avec motif et notification
    public function rejeterOrganisateur(Request $request, User $user)
    {
        if ($user->role !== 'admin' || ! in_array($user->statut, ['en_attente', 'incomplet', 'corrections_demandees', 'corrections_apportees'])) {
            return back()->with('error', 'Action non autorisée.');
        }

        $request->validate(['motif' => 'required|string|max:2000']);

        $user->update(['statut' => 'rejete']);

        try {
            Mail::to($user->email)->queue(new RegistrationRejected($user, $request->motif));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Email rejet organisateur non envoyé : ' . $e->getMessage());
        }

        Log::create([
            'type_operation' => 'organisateur_rejete',
            'ticket_id' => null,
            'details' => $this->avecActeur(['user_id' => $user->id, 'email' => $user->email, 'motif' => $request->motif]),
            'ip' => request()->ip(),
        ]);

        return back()->with('success', "Organisateur {$user->nom} rejeté avec notification.");
    }

    // Demande des corrections sur le profil d'un organisateur
    public function demanderCorrectionsOrganisateur(Request $request, User $user)
    {
        if ($user->role !== 'admin' || ! in_array($user->statut, ['en_attente', 'incomplet', 'corrections_demandees', 'corrections_apportees'])) {
            return back()->with('error', 'Action non autorisée.');
        }

        $request->validate(['motif' => 'required|string|max:2000']);

        $user->update(['statut' => 'corrections_demandees']); // Change le statut

        Mail::to($user->email)->queue(new RegistrationCorrections($user, $request->motif)); // Email de notification

        Message::create([ // Notification système dans l'appli
            'user_id' => $user->id,
            'objet' => 'Corrections demandées sur votre profil',
            'message' => "Bonjour {$user->nom},\n\nVotre demande de compte organisateur nécessite des corrections avant de pouvoir être validée.\n\nMotif : {$request->motif}\n\nConnectez-vous à votre compte pour apporter les modifications nécessaires via \"Compléter mon profil\".",
            'lu' => false,
        ]);

        Log::create([
            'type_operation' => 'organisateur_corrections',
            'ticket_id' => null,
            'details' => $this->avecActeur(['user_id' => $user->id, 'email' => $user->email, 'motif' => $request->motif]),
            'ip' => request()->ip(),
        ]);

        return back()->with('success', "Corrections demandées à {$user->nom} par email.");
    }

    // Supprime définitivement un organisateur
    public function supprimerOrganisateur(User $user)
    {
        if ($user->role !== 'admin') {
            return back()->with('error', 'Action non autorisée.'); // Seuls les admins peuvent être supprimés
        }

        // Corbeille : le compte est masqué et ne peut plus se connecter, mais rien n'est
        // effacé (événements, ventes, retraits). Restaurable depuis la corbeille.
        $user->mettreALaCorbeille(auth('superadmin')->user()?->email);

        Log::create([ // Log de suppression
            'type_operation' => 'organisateur_supprime',
            'ticket_id' => null,
            'details' => $this->avecActeur(['user_id' => $user->id, 'email' => $user->email, 'nom' => $user->nom, 'mode' => 'corbeille']),
            'ip' => request()->ip(),
        ]);

        return redirect()->route('superadmin.organisateurs')
            ->with('success', "Organisateur {$user->nom} placé dans la corbeille. Vous pouvez le restaurer depuis la corbeille.");
    }

    // Corbeille des comptes organisateurs supprimés
    public function corbeilleOrganisateurs()
    {
        $comptes = User::onlyTrashed()
            ->where('role', 'admin')
            ->withCount('evenements')
            ->orderByDesc('deleted_at')
            ->paginate(PerPage::resolve());

        return view('superadmin.organisateurs-corbeille', compact('comptes'));
    }

    // Restaure un organisateur de la corbeille, avec son statut d'avant
    public function restaurerOrganisateur(int $id)
    {
        $user = User::onlyTrashed()->where('role', 'admin')->findOrFail($id);
        $user->restaurerDeLaCorbeille();

        Log::create([
            'type_operation' => 'organisateur_restaure',
            'ticket_id' => null,
            'details' => $this->avecActeur(['user_id' => $user->id, 'email' => $user->email, 'nom' => $user->nom]),
            'ip' => request()->ip(),
        ]);

        return redirect()->route('superadmin.organisateurs.corbeille')
            ->with('success', "Organisateur {$user->nom} restauré avec toutes ses données.");
    }

    // Suppression définitive (irréversible) d'un compte déjà dans la corbeille
    public function supprimerDefinitivementOrganisateur(Request $request, int $id)
    {
        $this->exigerSuperAdmin();
        $user = User::onlyTrashed()->where('role', 'admin')->findOrFail($id);

        $request->validate(['confirmation' => 'required|in:'.$user->email], [
            'confirmation.in' => 'Tapez exactement l\'email du compte pour confirmer.',
            'confirmation.required' => 'Tapez l\'email du compte pour confirmer.',
        ]);

        Log::create([
            'type_operation' => 'organisateur_supprime_definitivement',
            'ticket_id' => null,
            'details' => $this->avecActeur(['user_id' => $user->id, 'email' => $user->email, 'nom' => $user->nom]),
            'ip' => request()->ip(),
        ]);

        $user->forceDelete(); // efface aussi ses événements, ventes, retraits… (cascade)

        return redirect()->route('superadmin.organisateurs.corbeille')
            ->with('success', "Organisateur {$user->nom} supprimé définitivement.");
    }

    // Relance manuelle d'un organisateur qui n'a pas soumis ses pièces
    public function rappelProfilOrganisateur(User $user)
    {
        if ($user->role !== 'admin' || $user->statut !== 'incomplet' || !$user->email) {
            return back()->with('error', 'Rappel possible uniquement pour un profil incomplet.');
        }

        Mail::to($user->email)->send(new \App\Mail\RappelProfilIncomplet($user));
        $user->forceFill([
            'rappel_profil_envoye_le' => now(),
            'premier_rappel_envoye_le' => $user->premier_rappel_envoye_le ?? now(),
        ])->save();

        Log::create([
            'type_operation' => 'rappel_profil_incomplet',
            'ticket_id' => null,
            'details' => [
                'user_id' => $user->id,
                'email' => $user->email,
                'envoye_par' => auth('superadmin')->user()->email,
            ],
            'ip' => request()->ip(),
        ]);

        return back()->with('success', "Rappel envoyé à {$user->nom}.");
    }

    // Envoie un email personnalisé à un organisateur
    public function envoyerEmailOrganisateur(Request $request, User $user)
    {
        $request->validate([
            'sujet' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        Mail::send('emails.message-paxevent', ['texte' => $request->message], function ($mail) use ($request, $user) {
            $mail->to($user->email)
                ->subject($request->sujet)
                ->replyTo(auth('superadmin')->user()->email);
        });

        Log::create([
            'type_operation' => 'email_organisateur',
            'ticket_id' => null,
            'details' => [
                'user_id' => $user->id,
                'email' => $user->email,
                'sujet' => $request->sujet,
                'envoye_par' => auth('superadmin')->user()->email,
            ],
            'ip' => request()->ip(),
        ]);

        return back()->with('success', "Email envoyé à {$user->nom}.");
    }

    // Vue détaillée d'un organisateur avec toutes ses statistiques
    public function voirOrganisateur(User $user)
    {
        if ($user->role !== 'admin') {
            abort(404); // Seuls les organisateurs sont accessibles
        }

        $evenements = Evenement::where('user_id', $user->id)
            ->withCount(['tickets as tickets_vendus' => fn ($q) => $q->where('statut_paiement', 'payé')])
            ->withSum(['tickets as recettes' => fn ($q) => $q->where('statut_paiement', 'payé')], 'montant')
            ->orderByDesc('date_event')
            ->get();

        $totalTickets = $evenements->sum('tickets_vendus');
        $totalRecettes = $evenements->sum('recettes');

        $ticketsQuery = Ticket::whereIn('evenement_id', $evenements->pluck('id'))->where('statut_paiement', 'payé');

        $mobileRecettes = (clone $ticketsQuery)->whereNotIn('methode_paiement', ['cash', 'especes'])->sum('montant');
        $cashRecettes = (clone $ticketsQuery)->whereIn('methode_paiement', ['cash', 'especes'])->sum('montant');

        $commissionPct = \App\Services\CommissionAcheteur::taux();
        $statsFinancieres = $user->statsFinancieres();
        $commission = $statsFinancieres['commissionTotale'];
        $commissionAffiliation = $statsFinancieres['commissionAffiliation'];
        $recettesNettes = $totalRecettes - $statsFinancieres['commissionOrganisateur'] - $commissionAffiliation;
        $physiqueRecettes = $statsFinancieres['physiqueRecettes'];
        $physiqueQuantite = $statsFinancieres['physiqueQuantite'];
        $commissionPhysiqueTotale = $statsFinancieres['commissionPhysiqueTotale'];
        $totalRetraits = (float) Withdrawal::where('user_id', $user->id)
            ->whereIn('status', ['en_attente', 'en_cours', 'payé'])
            ->sum('montant');
        // Même calcul que la page Retraits de l'organisateur
        $solde = $user->soldeRetrait();
        $retirable = $solde['soldeDisponible'];
        $bilan = app(\App\Services\BilanFinancier::class)->pourEvenements($evenements);
        $retraitsHistorique = Withdrawal::where('user_id', $user->id)->latest()->get();

        $historique = $this->historiqueAjustements('organisateur', $user->id);

        $aujourdhui = Ticket::whereIn('evenement_id', $evenements->pluck('id'))
            ->where('statut_paiement', 'payé')
            ->whereDate('date_achat', today())
            ->count();

        $scansAujourdhui = Log::where('type_operation', 'scan')
            ->whereDate('created_at', today())
            ->whereHas('ticket', fn ($q) => $q->whereIn('evenement_id', $evenements->pluck('id')))
            ->count();

        $agentsScan = Agent::whereIn('evenement_id', $evenements->pluck('id'))->count();
        $agentsVente = AgentVente::whereIn('evenement_id', $evenements->pluck('id'))->count();

        $attributions = AttributionAgent::with('evenement')
            ->where('user_id', $user->id)
            ->orderByRaw('evenement_id IS NULL')
            ->orderBy('id')
            ->get();

        foreach ($attributions as $attr) {
            if ($attr->evenement_id) {
                $attr->usage_scan = Agent::where('evenement_id', $attr->evenement_id)->where('actif', true)->count();
                $attr->usage_vente = AgentVente::where('evenement_id', $attr->evenement_id)->where('actif', true)->count();
            } else {
                $attr->usage_scan = Agent::whereIn('evenement_id', $evenements->pluck('id'))->where('actif', true)->count();
                $attr->usage_vente = AgentVente::whereIn('evenement_id', $evenements->pluck('id'))->where('actif', true)->count();
            }
        }

        $tickets = Ticket::whereIn('evenement_id', $evenements->pluck('id'))
            ->with('evenement', 'tarif')
            ->where('statut_paiement', 'payé')
            ->latest('date_achat')
            ->paginate(PerPage::resolve());

        return view('superadmin.organisateur-show', compact(
            'user', 'evenements', 'totalTickets', 'totalRecettes',
            'aujourdhui', 'scansAujourdhui',
            'agentsScan', 'agentsVente', 'attributions', 'tickets',
            'mobileRecettes', 'cashRecettes', 'commissionPct',
            'commission', 'recettesNettes', 'retirable',
            'physiqueRecettes', 'commissionPhysiqueTotale', 'physiqueQuantite',
            'historique', 'bilan', 'solde', 'retraitsHistorique'
        ) + ['interventions' => $this->historiqueActionsOrganisateur($user)]);
    }

    /**
     * Historique des rappels, messages et décisions envoyés à un organisateur.
     * Les rappels automatiques ne sont pas journalisés : on les reconstruit
     * depuis la date du premier rappel lorsqu'aucun rappel manuel plus ancien
     * n'existe (le cas échéant, cette date est celle d'une relance manuelle).
     */
    private function historiqueActionsOrganisateur(User $user)
    {
        $actions = Log::where('details', 'like', '%"user_id":'.$user->id.'%')
            ->whereIn('type_operation', [
                'organisateur_approuve', 'organisateur_rejete', 'organisateur_suspendu',
                'organisateur_reactive', 'organisateur_corrections', 'organisateur_supprime',
                'organisateur_restaure', 'rappel_profil_incomplet', 'email_organisateur',
            ])
            ->orderBy('created_at', 'desc')
            ->limit(30)
            ->get();

        $premier = $user->premier_rappel_envoye_le;
        if ($premier && $actions->where('type_operation', 'rappel_profil_incomplet')
            ->every(fn ($log) => \Carbon\Carbon::parse($log->created_at)->greaterThan($premier))) {
            $actions->push((object) [
                'type_operation' => 'rappel_profil_incomplet',
                'created_at' => $premier,
                'details' => ['source' => 'automatique'],
            ]);
            $actions = $actions->sortByDesc('created_at')->take(30)->values();
        }

        return $actions;
    }

    // Fiche Excel de l'organisateur : historique de ses retraits, bilan par
    // événement et récapitulatif (encaissé, versé, reste à verser).
    public function exporterRetraitsOrganisateur(User $user)
    {
        if ($user->role !== 'admin') {
            abort(404);
        }

        $organisation = $user->organisation ?: trim($user->nom.' '.$user->prenom);
        $titre = ['Fiche des retraits — '.$organisation, 'Organisateur : '.trim($user->nom.' '.$user->prenom).' · '.$user->email.($user->telephone ? ' · '.$user->telephone : ''), 'Éditée le '.now()->format('d/m/Y à H:i')];
        $statuts = ['payé' => 'Payé', 'rejeté' => 'Rejeté', 'en_cours' => 'En cours', 'en_attente' => 'En attente', 'approuvé' => 'Approuvé'];

        // 1. Historique des retraits (tous statuts, du plus ancien au plus récent)
        $retraits = Withdrawal::where('user_id', $user->id)->orderBy('created_at')->get();
        $lignesRetraits = $retraits->map(fn (Withdrawal $w) => [
            $w->id,
            $organisation,
            $w->created_at,
            (float) $w->montant,
            $statuts[$w->status] ?? ucfirst((string) $w->status),
            $w->processed_at,
            $w->nom,
            strtoupper((string) $w->reseau),
            $w->mobile,
            (float) $w->commission_percentage,
            (string) $w->admin_notes,
        ])->all();
        $totalPaye = (float) $retraits->where('status', 'payé')->sum('montant');

        // 2. Bilan par événement (les retraits portent sur le solde global, pas sur un événement)
        $evenements = Evenement::where('user_id', $user->id)->orderBy('date_event')->get();
        $bilanService = app(\App\Services\BilanFinancier::class);
        $lignesEvenements = $evenements->map(function (Evenement $e) use ($bilanService) {
            $b = $bilanService->pourEvenements(collect([$e]));

            return [
                $e->titre,
                $e->date_event,
                ucfirst((string) $e->statut),
                (float) $b['mobile'],
                (float) $b['especes'],
                (float) $b['physique'],
                (float) $b['montant_genere'],
                (float) ($b['commission_organisateur'] + $b['commission_physique'] + $b['commission_affiliation']),
                (float) $b['net_organisateur'],
            ];
        })->all();
        $somme = fn (int $i) => (float) array_sum(array_column($lignesEvenements, $i));

        // 3. Récapitulatif : même calcul que la page Retraits de l'organisateur
        $solde = $user->soldeRetrait();
        $recap = [
            ['Mobile Money encaissé par PaxEvent', (float) $solde['mobileRecettes']],
            ['Commissions prélevées (PaxEvent + affiliés)', (float) ($solde['commissionImputee'] + $solde['commissionAffiliation'])],
            ['Retraits payés', (float) $solde['retraitsPayes']],
            ['Retraits en attente / en cours', (float) $solde['retraitsEnCours']],
            ['Remboursements en cours', (float) $solde['remboursementsEnCours']],
            ['Reste à verser (retirable)', (float) $solde['soldeDisponible']],
        ];

        $fichier = 'Retraits-'.\Illuminate\Support\Str::slug($organisation).'-'.now()->format('Y-m-d').'.xlsx';

        return (new \App\Support\XlsxWriter)
            ->onglet('Retraits',
                ['N°', 'Organisation', 'Date et heure de la demande', 'Montant', 'Statut', 'Traité le', 'Bénéficiaire', 'Réseau', 'Numéro', 'Commission (%)', 'Note'],
                $lignesRetraits,
                ['Date et heure de la demande' => 'date', 'Montant' => 'montant', 'Traité le' => 'date'],
                $titre,
                ['', 'Total payé', '', $totalPaye, '', '', '', '', '', '', '']
            )
            ->onglet('Par événement',
                ['Événement', 'Date', 'Statut', 'Mobile Money (PaxEvent)', 'Espèces', 'Billets physiques', 'Montant généré', 'Commissions', 'Net organisateur'],
                $lignesEvenements,
                ['Date' => 'date', 'Mobile Money (PaxEvent)' => 'montant', 'Espèces' => 'montant', 'Billets physiques' => 'montant', 'Montant généré' => 'montant', 'Commissions' => 'montant', 'Net organisateur' => 'montant'],
                $titre,
                ['Total', '', '', $somme(3), $somme(4), $somme(5), $somme(6), $somme(7), $somme(8)]
            )
            ->onglet('Récapitulatif', ['Rubrique', 'Montant'], $recap, ['Montant' => 'montant'], $titre)
            ->telecharger($fichier);
    }

    // Aperçu du contrat de prestation d'un organisateur (avant validation du compte)
    public function voirContrat(User $user)
    {
        if ($user->role !== 'admin') {
            abort(404);
        }

        $nomFichier = 'Contrat-Prestation-PaxEvent-' . $user->id . '.pdf';

        return app(ContratService::class)->pdf($user)->stream($nomFichier);
    }

    // Liste des demandes de retrait
    public function retraits()
    {
        $retraits = Withdrawal::with('user')
            ->orderByRaw("FIELD(status, 'en_attente', 'en_cours', 'approuvé', 'payé', 'rejeté')")
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve());

        $stats = [
            'en_attente' => Withdrawal::where('status', 'en_attente')->count(),
            'en_cours' => Withdrawal::where('status', 'en_cours')->count(),
            'approuve' => Withdrawal::where('status', 'payé')->sum('montant'),
            'total' => Withdrawal::where('status', 'payé')->count(),
        ];

        return view('superadmin.retraits', compact('retraits', 'stats'));
    }

    // Approuve une demande → en cours de traitement
    public function approuverRetrait(Withdrawal $withdrawal, Request $request)
    {
        $updated = Withdrawal::where('id', $withdrawal->id)->where('status', 'en_attente')->update([
            'status' => 'en_cours',
            'admin_notes' => $request->input('admin_notes'),
            'processed_at' => now(),
        ]);

        if (! $updated) {
            return back()->with('error', 'Ce retrait a déjà été traité.');
        }

        $withdrawal->refresh();
        RetraitController::notifierOrganisateur($withdrawal, 'en_cours');

        Log::create([
            'type_operation' => 'retrait_approuve',
            'ticket_id' => null,
            'details' => $this->avecActeur([
                'retrait_id' => $withdrawal->id,
                'organisateur_id' => $withdrawal->user_id,
                'montant' => $withdrawal->montant,
            ]),
            'ip' => request()->ip(),
        ]);

        return back()->with('success', 'Retrait approuvé. En attente de transfert.');
    }

    // Confirme le paiement effectué → payé
    public function confirmerRetrait(Withdrawal $withdrawal, Request $request)
    {
        $updated = Withdrawal::where('id', $withdrawal->id)->where('status', 'en_cours')->update([
            'status' => 'payé',
            'admin_notes' => $request->input('admin_notes', $withdrawal->admin_notes),
            'processed_at' => now(),
        ]);

        if (! $updated) {
            return back()->with('error', 'Ce retrait n\'est pas en cours de traitement.');
        }

        $withdrawal->refresh();
        RetraitController::notifierOrganisateur($withdrawal, 'paye');

        Log::create([
            'type_operation' => 'retrait_confirme',
            'ticket_id' => null,
            'details' => $this->avecActeur([
                'retrait_id' => $withdrawal->id,
                'organisateur_id' => $withdrawal->user_id,
                'montant' => $withdrawal->montant,
            ]),
            'ip' => request()->ip(),
        ]);

        return back()->with('success', 'Paiement confirmé. L\'organisateur a été notifié.');
    }

    // Rejette une demande de retrait
    public function rejeterRetrait(Withdrawal $withdrawal, Request $request)
    {
        if (! in_array($withdrawal->status, ['en_attente', 'en_cours'])) {
            return back()->with('error', 'Ce retrait ne peut plus être rejeté.');
        }

        $motifs = $request->input('motifs', []);
        $autreRaison = trim($request->input('autre_raison', ''));

        $raisons = [];
        $labels = [
            'numero_invalide' => 'Numéro invalide',
            'doublon' => 'Doublon de demande',
            'numero_reseau' => 'Numéro ne correspond pas au réseau sélectionné',
        ];
        foreach ($motifs as $m) {
            if (isset($labels[$m])) {
                $raisons[] = $labels[$m];
            }
        }
        if ($autreRaison !== '') {
            $raisons[] = $autreRaison;
        }

        $notes = $raisons ? implode("\n", $raisons) : ($request->input('admin_notes') ?: 'Non spécifiée');

        $withdrawal->update([
            'status' => 'rejeté',
            'admin_notes' => $notes,
            'processed_at' => now(),
        ]);

        RetraitController::notifierOrganisateur($withdrawal, 'rejete');

        Log::create([
            'type_operation' => 'retrait_rejete',
            'ticket_id' => null,
            'details' => $this->avecActeur([
                'retrait_id' => $withdrawal->id,
                'organisateur_id' => $withdrawal->user_id,
                'montant' => $withdrawal->montant,
                'motif' => $notes,
            ]),
            'ip' => request()->ip(),
        ]);

        return back()->with('success', 'Retrait rejeté. L\'organisateur a été notifié.');
    }

    // Liste les demandes de modification de prix de tarifs envoyées par les organisateurs
    public function demandesModificationTarifs()
    {
        $demandes = DemandeModificationTarif::with('evenement', 'tarif', 'user')
            ->orderByRaw("FIELD(statut, 'en_attente', 'approuve', 'refuse')")
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve());

        $stats = [
            'en_attente' => DemandeModificationTarif::where('statut', 'en_attente')->count(),
            'approuve' => DemandeModificationTarif::where('statut', 'approuve')->count(),
            'refuse' => DemandeModificationTarif::where('statut', 'refuse')->count(),
            'total' => DemandeModificationTarif::count(),
        ];

        return view('superadmin.demandes-modification-tarifs', compact('demandes', 'stats'));
    }

    // Approuve une demande : applique le nouveau prix au tarif et notifie l'organisateur
    public function approuverDemandeModificationTarif(Request $request, DemandeModificationTarif $demande)
    {
        if ($demande->statut !== 'en_attente') {
            return back()->with('error', 'Cette demande a déjà été traitée.');
        }

        $demande->update([
            'statut' => 'approuve',
            'notes' => $request->input('notes'),
            'traitee_le' => now(),
        ]);

        $demande->refresh();
        $demande->tarif->update(['prix' => $demande->nouveau_prix]);

        Message::create([
            'user_id' => $demande->user_id,
            'nom_complet' => 'PaxEvent',
            'email' => 'contact@paxevent.com',
            'objet' => 'Modification de tarif approuvée — PaxEvent',
            'message' => 'Votre demande de modification du prix du tarif « '.$demande->tarif->nom.' » ('.
                number_format($demande->ancien_prix, 0, ',', ' ').' F → '.number_format($demande->nouveau_prix, 0, ',', ' ').' F) '.
                'pour l\'événement « '.$demande->evenement->titre.' » a été approuvée par PaxEvent.',
            'lu' => false,
        ]);

        // Notifie l'organisateur par email en plus de la notification du tableau de bord.
        $organisateur = $demande->user;
        if ($organisateur && $organisateur->email) {
            Mail::to($organisateur->email)->queue(new TarifDemandeApprouvee($demande));
        }

        Log::create([
            'type_operation' => 'demande_modification_tarif_approuve',
            'ticket_id' => null,
            'details' => $this->avecActeur([
                'demande_id' => $demande->id,
                'evenement_id' => $demande->evenement_id,
                'tarif_id' => $demande->tarif_id,
                'organisateur_id' => $demande->user_id,
                'ancien_prix' => $demande->ancien_prix,
                'nouveau_prix' => $demande->nouveau_prix,
            ]),
            'ip' => request()->ip(),
        ]);

        return back()->with('success', 'Demande approuvée. Le nouveau prix a été appliqué et l\'organisateur a été notifié.');
    }

    // Refuse une demande : ne modifie pas le prix et notifie l'organisateur
    public function refuserDemandeModificationTarif(Request $request, DemandeModificationTarif $demande)
    {
        if ($demande->statut !== 'en_attente') {
            return back()->with('error', 'Cette demande a déjà été traitée.');
        }

        $notes = $request->input('notes') ?: 'Non spécifiée';

        $demande->update([
            'statut' => 'refuse',
            'notes' => $notes,
            'traitee_le' => now(),
        ]);

        $demande->refresh();

        Message::create([
            'user_id' => $demande->user_id,
            'nom_complet' => 'PaxEvent',
            'email' => 'contact@paxevent.com',
            'objet' => 'Modification de tarif refusée — PaxEvent',
            'message' => 'Votre demande de modification du prix du tarif « '.$demande->tarif->nom.' » '.
                'pour l\'événement « '.$demande->evenement->titre.' » a été refusée par PaxEvent. Raison : '.$notes,
            'lu' => false,
        ]);

        // Notifie l'organisateur par email en plus de la notification du tableau de bord.
        $organisateur = $demande->user;
        if ($organisateur && $organisateur->email) {
            Mail::to($organisateur->email)->queue(new TarifDemandeRefusee($demande, $notes));
        }

        Log::create([
            'type_operation' => 'demande_modification_tarif_refuse',
            'ticket_id' => null,
            'details' => $this->avecActeur([
                'demande_id' => $demande->id,
                'evenement_id' => $demande->evenement_id,
                'tarif_id' => $demande->tarif_id,
                'organisateur_id' => $demande->user_id,
                'notes' => $notes,
            ]),
            'ip' => request()->ip(),
        ]);

        return back()->with('error', 'Demande refusée. L\'organisateur a été notifié.');
    }

    // Liste des demandes de remboursement
    public function demandesRemboursement()
    {
        $demandes = DemandeRemboursement::with('organisateur', 'evenement', 'tickets')
            ->orderByRaw("FIELD(statut, 'en_attente', 'en_cours', 'rembourse', 'refuse')")
            ->orderByDesc('created_at')
            ->paginate(PerPage::resolve());

        $stats = [
            'en_attente' => DemandeRemboursement::where('statut', 'en_attente')->count(),
            'en_cours' => DemandeRemboursement::where('statut', 'en_cours')->count(),
            'total_montant' => DemandeRemboursement::whereIn('statut', ['en_attente', 'en_cours'])->sum('montant_total'),
            'rembourse_mois' => DemandeRemboursement::where('statut', 'rembourse')
                ->whereMonth('traitee_le', now()->month)->sum('montant_total'),
        ];

        return view('superadmin.remboursements.index', compact('demandes', 'stats'));
    }

    // Détail d'une demande de remboursement
    public function voirDemandeRemboursement(DemandeRemboursement $demande)
    {
        $demande->load('organisateur', 'evenement', 'tickets.tarif', 'traiteePar');
        $soldeOrganisateur = $demande->organisateur->soldeHorsDemande($demande); // Solde actuel de l'organisateur

        return view('superadmin.remboursements.show', compact('demande', 'soldeOrganisateur'));
    }

    // Approuve une demande de remboursement (vérifie le solde)
    public function approuverDemandeRemboursement(DemandeRemboursement $demande, Request $request)
    {
        if ($demande->statut !== 'en_attente') {
            return back()->with('error', 'Cette demande a déjà été traitée.'); // Déjà traitée
        }

        // Vérifie que l'organisateur a un solde suffisant
        $solde = $demande->organisateur->soldeHorsDemande($demande);
        if ($solde < $demande->montant_total) {
            return back()->with('error', 'Solde insuffisant de l\'organisateur ('
                .number_format($solde, 0, ',', ' ').' F) pour couvrir ce remboursement de '
                .number_format($demande->montant_total, 0, ',', ' ').' F.');
        }

        $validated = $request->validate([
            'notes_admin' => 'nullable|string|max:1000',
        ]);

        $demande->update([
            'statut' => 'en_cours',
            'notes_admin' => $validated['notes_admin'] ?? null,
            'traitee_par' => auth('superadmin')->id(),
        ]);

        Log::create([
            'type_operation' => 'remboursement',
            'ticket_id' => null,
            'details' => $this->avecActeur([
                'action' => 'approbation_remboursement',
                'demande_id' => $demande->id,
                'montant' => $demande->montant_total,
                'par' => auth('superadmin')->user()->email,
            ]),
            'ip' => request()->ip(),
        ]);

        return back()->with('success', 'Demande approuvée. Le superadmin peut maintenant procéder au remboursement sur FedaPay puis confirmer.');
    }

    // Confirme le remboursement après traitement sur FedaPay
    public function confirmerRemboursement(DemandeRemboursement $demande)
    {
        if ($demande->statut !== 'en_cours') {
            return back()->with('error', 'Cette demande doit d\'abord être en cours.'); // Statut requis
        }

        $demande->load('tickets', 'organisateur', 'evenement');

        DB::beginTransaction(); // Transaction pour atomicité
        try {
            // Verrou pessimiste : évite la double confirmation simultanée
            $lockedDemande = DemandeRemboursement::whereKey($demande->id)->lockForUpdate()->firstOrFail();

            if ($lockedDemande->statut !== 'en_cours') {
                DB::rollBack();

                return back()->with('error', 'Cette demande doit d\'abord être en cours.'); // Statut requis
            }

            // Rembourse chaque ticket individuellement
            foreach ($demande->tickets as $ticket) {
                $lockedTicket = Ticket::whereKey($ticket->id)->lockForUpdate()->first();
                if (! $lockedTicket || $lockedTicket->statut_paiement === 'remboursé') {
                    continue; // Déjà remboursé (double clic)
                }
                $lockedTicket->update(['statut_paiement' => 'remboursé']);

                Log::create([
                    'ticket_id' => $ticket->id,
                    'type_operation' => 'remboursement',
                    'details' => $this->avecActeur([
                        'action' => 'remboursement_effectue',
                        'demande_id' => $demande->id,
                        'montant' => $ticket->montant,
                        'transaction_id' => $ticket->transaction_id,
                        'par' => auth('superadmin')->user()->email,
                    ]),
                    'ip' => request()->ip(),
                ]);
            }

            $demande->update([
                'statut' => 'rembourse',
                'traitee_le' => now(),
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Erreur lors de la confirmation du remboursement.');
        }

        $nomsTickets = $demande->tickets->pluck('code_unique')->implode(', ');
        $nb = $demande->tickets->count();
        $montant = number_format($demande->montant_total, 0, ',', ' ');

        foreach ($demande->tickets as $ticket) {
            try {
                Mail::send('emails.message-paxevent', ['texte' => 
                    "Votre ticket pour \"{$ticket->evenement->titre}\" a été remboursé.\n\n".
                    "Code ticket : {$ticket->code_unique}\n".
                    'Montant remboursé : '.number_format($ticket->montant, 0, ',', ' ')." F\n".
                    "Motif : {$demande->motif}\n\n".
                    "Si vous avez des questions, contactez l'organisateur."],
                    function ($m) use ($ticket) {
                        $m->to($ticket->email_acheteur)
                            ->subject("Remboursement effectué : {$ticket->evenement->titre} — PaxEvent");
                    }
                );
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Email remboursement non envoyé à '.$ticket->email_acheteur);
            }
        }

        try {
            Mail::send('emails.message-paxevent', ['texte' => 
                "Bonjour {$demande->organisateur->nom},\n\n".
                "La demande de remboursement pour {$demande->evenement?->titre} a été confirmée.\n".
                "Tickets concernés : {$nomsTickets}\n".
                "Montant total : {$montant} F\n\n".
                'Le remboursement a été traité via FedaPay.'],
                function ($m) use ($demande) {
                    $m->to($demande->organisateur->email)
                        ->subject("Remboursement confirmé : {$demande->evenement?->titre} — PaxEvent");
                }
            );
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Email organisateur remboursement non envoyé');
        }

        Message::create([
            'user_id' => null,
            'evenement_id' => $demande->evenement_id,
            'nom_complet' => auth('superadmin')->user()->nom,
            'email' => auth('superadmin')->user()->email,
            'objet' => 'Remboursement traité - '.($demande->evenement?->titre ?? ''),
            'message' => "Remboursement de {$montant} F confirmé pour {$nb} ticket(s).\nTraitée par ".auth('superadmin')->user()->email,
        ]);

        return redirect()->route('superadmin.remboursements.demandes')
            ->with('success', "Remboursement confirmé. {$nb} ticket(s) remboursé(s) pour {$montant} F. Les acheteurs ont été notifiés par email.");
    }

    // Refuse une demande de remboursement
    public function refuserDemandeRemboursement(DemandeRemboursement $demande, Request $request)
    {
        if ($demande->statut !== 'en_attente') {
            return back()->with('error', 'Cette demande a déjà été traitée.'); // Déjà traitée
        }

        $validated = $request->validate([
            'motif_refus' => 'required|string|min:5|max:2000',
        ]);

        $demande->update([
            'statut' => 'refuse',
            'notes_admin' => $validated['motif_refus'],
            'traitee_par' => auth('superadmin')->id(),
            'traitee_le' => now(),
        ]);

        try {
            Mail::send('emails.message-paxevent', ['texte' => 
                "Bonjour {$demande->organisateur->nom},\n\n".
                "Votre demande de remboursement pour {$demande->evenement?->titre} a été refusée.\n\n".
                "Motif : {$validated['motif_refus']}\n\n".
                "Contactez PaxEvent pour plus d'informations."],
                function ($m) use ($demande) {
                    $m->to($demande->organisateur->email)
                        ->subject('Demande de remboursement refusée — PaxEvent');
                }
            );
        } catch (\Exception $e) {
        }

        Log::create([
            'type_operation' => 'remboursement',
            'ticket_id' => null,
            'details' => $this->avecActeur([
                'action' => 'refus_remboursement',
                'demande_id' => $demande->id,
                'motif' => $validated['motif_refus'],
                'par' => auth('superadmin')->user()->email,
            ]),
            'ip' => request()->ip(),
        ]);

        return back()->with('success', 'Demande de remboursement refusée.');
    }

    // Liste de tous les abonnés newsletter
    public function newsletter()
    {
        $abonnes = Newsletter::orderByDesc('created_at')->paginate(PerPage::resolve());
        $totalActifs = Newsletter::where('actif', true)->count();
        $totalInactifs = Newsletter::where('actif', false)->count();

        return view('superadmin.newsletter', compact('abonnes', 'totalActifs', 'totalInactifs'));
    }

    // Envoyer un message à tous les abonnés actifs
    public function envoyerNewsletter(Request $request)
    {
        $validated = $request->validate([
            'objet' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        $abonnesActifs = Newsletter::where('actif', true)->pluck('email');

        if ($abonnesActifs->isEmpty()) {
            return back()->with('error', 'Aucun abonné actif à qui envoyer un message.');
        }

        $superadmin = auth('superadmin')->user();

        foreach ($abonnesActifs as $email) {
            Mail::to($email)->queue(new NewsletterMassEmail(
                $validated['objet'],
                $validated['message'],
                $superadmin->nom,
                $superadmin->email
            ));
        }

        Log::create([
            'type_operation' => 'newsletter',
            'ticket_id' => null,
            'details' => [
                'action' => 'envoi_newsletter_masse',
                'objet' => $validated['objet'],
                'destinataires' => $abonnesActifs->count(),
                'par' => $superadmin->email,
            ],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Message envoyé à {$abonnesActifs->count()} abonné(s).");
    }

    // ============================================================
    // Support technique : réconciliation des paiements FedaPay
    // ============================================================

    // Recherche un incident paiement par transaction, email, téléphone ou code
    public function support(Request $request)
    {
        $transactionId = trim($request->input('transaction_id', ''));
        $email = strtolower(trim($request->input('email', '')));
        $telephone = trim($request->input('telephone', ''));
        $code = trim($request->input('code', ''));
        $evenementId = $request->integer('evenement_id') ?: null;

        $tickets = collect();
        $verification = $request->session()->get('verification');

        if ($transactionId || $email || $telephone || $code || $evenementId) {
            $tickets = $this->reconciliation->trouverTickets(
                $transactionId ?: null,
                $email ?: null,
                $telephone ?: null,
                $code ?: null,
                $evenementId
            );
        }

        $incidents = Ticket::where('statut_paiement', 'en_attente')
            ->whereNotNull('fedapay_transaction_id')
            ->with('evenement')
            ->orderByDesc('date_achat')
            ->limit(30)
            ->get();

        $stats = [
            'en_attente' => Ticket::where('statut_paiement', 'en_attente')->count(),
            'incidents' => Ticket::where('statut_paiement', 'en_attente')->whereNotNull('fedapay_transaction_id')->count(),
            'rembourses_support' => DemandeRemboursement::where('origine', 'support_superadmin')->where('statut', 'rembourse')->sum('montant_total'),
        ];

        return view('superadmin.support.index', compact(
            'tickets',
            'verification',
            'incidents',
            'stats',
            'transactionId',
            'email',
            'telephone',
            'code',
            'evenementId',
        ));
    }

    // Vérifie une transaction FedaPay via l'API et affiche le résultat
    public function supportVerifier(Request $request)
    {
        $validated = $request->validate([
            'transaction_id' => 'required|string|max:100',
        ]);

        $verification = $this->reconciliation->verifier($validated['transaction_id']);

        $tickets = $this->reconciliation->trouverTickets($validated['transaction_id']);

        return back()
            ->with('verification', $verification)
            ->with('verification_tickets', $tickets)
            ->withInput();
    }

    // Confirme des tickets en attente (paiement vérifié, sinon force = override tracé)
    public function supportConfirmer(Request $request)
    {
        $validated = $request->validate([
            'ticket_ids' => 'required|array|min:1',
            'ticket_ids.*' => 'integer|exists:ticket,id',
            'transaction_id' => 'nullable|string|max:100',
            'force' => 'nullable',
            'notes' => 'nullable|string|max:1000',
        ]);

        $tickets = Ticket::whereIn('id', $validated['ticket_ids'])->get();
        $transactionId = trim($validated['transaction_id'] ?? '');
        if ($transactionId === '') {
            $transactionId = $tickets->first()?->fedapay_transaction_id ?? '';
        }
        $force = $request->boolean('force') || $transactionId === '';

        // Sauf force explicite, on vérifie toujours le paiement via l'API
        if (! $force) {
            $verification = $this->reconciliation->verifier($transactionId);
            if (! $verification['ok'] || ! $verification['approuve']) {
                return back()
                    ->withErrors(['transaction_id' => 'Paiement non vérifié via FedaPay ('.($verification['statut'] ?? 'API injoignable').'). Utilisez le forçage seulement après contrôle manuel.'])
                    ->withInput();
            }
        }

        $resultat = $this->reconciliation->confirmerTickets(
            $tickets,
            $transactionId !== '' ? $transactionId : null,
            null,
            null,
            $force
        );

        if (! $resultat['success']) {
            return back()->with('error', $resultat['message']);
        }

        Log::create([
            'type_operation' => 'reconciliation',
            'ticket_id' => null,
            'details' => [
                'action' => 'confirmation_support',
                'tickets' => $tickets->pluck('id'),
                'transaction_id' => $transactionId,
                'force' => $force,
                'notes' => $validated['notes'] ?? null,
                'par' => auth('superadmin')->user()->email,
            ],
            'ip' => $request->ip(),
        ]);

        foreach ($tickets as $ticket) {
            $this->marquerNotificationsLues($ticket);
        }

        return back()->with('success', $resultat['message']);
    }

    // Récupère les tarifs d'un événement pour le formulaire « Recréer un ticket »
    public function supportTarifs(Request $request)
    {
        $request->validate([
            'evenement_id' => 'required|exists:evenement,id',
        ]);

        $tarifs = Tarif::where('evenement_id', $request->evenement_id)
            ->orderBy('nom')
            ->get(['id', 'nom', 'prix']);

        return response()->json([
            'tarifs' => $tarifs,
            'gratuit' => Evenement::where('id', $request->evenement_id)->value('gratuit'),
        ]);
    }

    // Recrée un ticket purgé ou manquant
    public function supportRecreer(Request $request)
    {
        $validated = $request->validate([
            'evenement_id' => 'required|exists:evenement,id',
            'tarif_id' => 'nullable|exists:tarifs,id',
            'nom_acheteur' => 'required|string|max:255',
            'email' => 'required|email:filter|max:255',
            'telephone' => 'nullable|string|max:30',
            'montant' => 'nullable|numeric|min:0',
            'quantite' => 'required|integer|min:1|max:20',
            'transaction_id' => 'nullable|string|max:100',
            'fedapay_transaction_id' => 'nullable|string|max:100',
            'methode_paiement' => 'nullable|string|max:50',
        ]);

        $resultat = $this->reconciliation->recreerTicket($validated);

        if (! $resultat['success']) {
            return back()->with('error', $resultat['message']);
        }

        Log::create([
            'type_operation' => 'reconciliation',
            'ticket_id' => null,
            'details' => [
                'action' => 'recreation_support',
                'tickets' => $resultat['tickets']->pluck('id'),
                'par' => auth('superadmin')->user()->email,
            ],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', $resultat['message']);
    }

    // Supprime des tickets en attente abandonnés
    public function supportSupprimer(Request $request)
    {
        $validated = $request->validate([
            'ticket_ids' => 'required|array|min:1',
            'ticket_ids.*' => 'integer|exists:ticket,id',
            'motif' => 'nullable|string|max:1000',
        ]);

        $tickets = Ticket::whereIn('id', $validated['ticket_ids'])->get();
        $resultat = $this->reconciliation->supprimerGroupe($tickets, $validated['motif'] ?? null);

        Log::create([
            'type_operation' => 'reconciliation',
            'ticket_id' => null,
            'details' => [
                'action' => 'suppression_support',
                'tickets' => $tickets->pluck('id'),
                'par' => auth('superadmin')->user()->email,
            ],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', $resultat['message']);
    }

    // Renvoie l'email d'un ticket
    public function supportRenvoyerEmail(Request $request)
    {
        $validated = $request->validate([
            'ticket_id' => 'required|integer|exists:ticket,id',
        ]);

        $ticket = Ticket::findOrFail($validated['ticket_id']);
        $resultat = $this->reconciliation->renvoyerEmail($ticket);

        if ($resultat['success']) {
            $this->marquerNotificationsLues($ticket);
        }

        return back()->with(
            $resultat['success'] ? 'success' : 'error',
            $resultat['message']
        );
    }

    // Aperçu de l'email qui sera renvoyé à l'acheteur (avant envoi)
    public function supportApercuEmail(Request $request)
    {
        $validated = $request->validate([
            'ticket_id' => 'required|integer|exists:ticket,id',
        ]);

        $ticket = Ticket::with('evenement', 'tarif')->findOrFail($validated['ticket_id']);

        try {
            $mailable = new TicketEmail(collect([$ticket]));
            $html = $mailable->render();
            $subject = $mailable->envelope()->subject;
        } catch (\Throwable $e) {
            return response()->json(
                ['error' => 'Impossible de générer l\'aperçu : '.$e->getMessage()],
                422
            );
        }

        return response()->json([
            'to' => $ticket->email_acheteur,
            'subject' => $subject,
            'html' => $html,
        ]);
    }

    /**
     * Marque comme lues les notifications (incidents) liées à un ticket :
     * par ID de transaction FedaPay ou par email d'achat sur un incident paiement.
     */
    protected function marquerNotificationsLues(Ticket $ticket): void
    {
        Message::whereNull('user_id')
            ->where('lu', false)
            ->where(function ($q) use ($ticket) {
                $q->where(function ($t) use ($ticket) {
                    $t->whereNotNull('transaction_id')
                        ->whereIn('transaction_id', array_filter([
                            $ticket->fedapay_transaction_id,
                            $ticket->transaction_id,
                        ]));
                })->orWhere(function ($e) use ($ticket) {
                    $e->whereNotNull('email_achat')
                        ->where('email_achat', $ticket->email_acheteur)
                        ->where('objet', 'like', 'Incident paiement%');
                });
            })
            ->update(['lu' => true]);
    }

    // Affiche et marque comme lues les notifications (incidents) liées à un ticket
    public function supportVoirIncident(Request $request)
    {
        $validated = $request->validate([
            'ticket_id' => 'required|integer|exists:ticket,id',
        ]);

        $ticket = Ticket::findOrFail($validated['ticket_id']);

        $messages = Message::whereNull('user_id')
            ->where(function ($q) use ($ticket) {
                $q->where(function ($t) use ($ticket) {
                    $t->whereNotNull('transaction_id')
                        ->whereIn('transaction_id', array_filter([
                            $ticket->fedapay_transaction_id,
                            $ticket->transaction_id,
                        ]));
                })->orWhere(function ($e) use ($ticket) {
                    $e->whereNotNull('email_achat')
                        ->where('email_achat', $ticket->email_acheteur)
                        ->where('objet', 'like', 'Incident paiement%');
                });
            })
            ->orderByDesc('created_at')
            ->get();

        if ($messages->isNotEmpty()) {
            Message::whereIn('id', $messages->pluck('id'))->update(['lu' => true]);
        }

        return response()->json([
            'ticket_id' => $ticket->id,
            'code_unique' => $ticket->code_unique,
            'messages' => $messages->map(fn ($m) => [
                'nom_complet' => $m->nom_complet,
                'email' => $m->email,
                'telephone' => $m->telephone,
                'email_achat' => $m->email_achat,
                'objet' => $m->objet,
                'transaction_id' => $m->transaction_id,
                'message' => $m->message,
                'date' => $m->created_at?->format('d/m/Y H:i'),
            ]),
        ]);
    }

    // Remboursement direct superadmin (tickets payés, sans l'organisateur)
    public function supportRembourser(Request $request)
    {
        $validated = $request->validate([
            'ticket_ids' => 'required|array|min:1',
            'ticket_ids.*' => 'integer|exists:ticket,id',
            'motif' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        $tickets = Ticket::whereIn('id', $validated['ticket_ids'])->get();

        if ($tickets->where('statut_paiement', '!=', 'payé')->isNotEmpty()) {
            return back()->with('error', 'Seuls les tickets payés peuvent être remboursés.');
        }

        $resultat = $this->reconciliation->rembourser($tickets, $validated['motif'], $validated['notes'] ?? null);

        if (! $resultat['success']) {
            return back()->with('error', $resultat['message']);
        }

        Log::create([
            'type_operation' => 'reconciliation',
            'ticket_id' => null,
            'details' => [
                'action' => 'remboursement_support',
                'tickets' => $tickets->pluck('id'),
                'montant' => $tickets->sum('montant'),
                'par' => auth('superadmin')->user()->email,
            ],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', $resultat['message']);
    }
}
