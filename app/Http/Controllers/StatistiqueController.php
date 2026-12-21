<?php

namespace App\Http\Controllers;

use App\Services\CommissionAcheteur;
use App\Models\Ticket;
use App\Models\Evenement;
use App\Models\Log;
use App\Services\VentesChartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StatistiqueController extends Controller
{
    private VentesChartService $ventesChart;

    public function __construct(VentesChartService $ventesChart)
    {
        $this->ventesChart = $ventesChart;
    }


    // Page principale des statistiques avec tous les graphiques
    public function index(Request $request)
    {
        $periode = $this->ventesChart->normaliserPeriode($request->input('periode'));

        $startDate = $this->ventesChart->startDate($periode);

        // Récupère les IDs des événements de l'organisateur
        $evenementsIds = \Illuminate\Support\Facades\Auth::id()
            ? \App\Models\Evenement::where('user_id', \Illuminate\Support\Facades\Auth::id())->pluck('id')->toArray()
            : [];

        $query = Ticket::whereIn('evenement_id', $evenementsIds)->where('created_at', '>=', $startDate);
        $prevQuery = Ticket::whereIn('evenement_id', $evenementsIds)->where('created_at', '>=', $this->ventesChart->startDate($periode, true)) // Période précédente
            ->where('created_at', '<', $startDate);

        $stats = $this->computeStats($query, $prevQuery, $periode);
        $ventesParJour = $this->ventesChart->ventesParJour($startDate, $evenementsIds);
        $ventesCategories = $this->ventesChart->categories(Auth::user()?->type);
        $periodeGraphique = $this->ventesChart->libellePeriode($periode);
        $topEvenements = $this->getTopEvenements($evenementsIds);
        $paiementsParReseau = $this->getPaiementsParReseau($startDate, $evenementsIds);
        $activiteParJourSemaine = $this->getActiviteParJourSemaine($startDate, $evenementsIds);
        $resumeFinancier = $this->getResumeFinancier($startDate, $evenementsIds);
        $bilanEvenements = $this->getBilanParEvenement();
        $paiementsEchoues = Ticket::whereIn('evenement_id', $evenementsIds)
            ->where('statut_paiement', '!=', 'payé')
            ->where('created_at', '>=', now()->subDays(30))
            ->count();

        return view('admin.statistiques.index', compact(
            'stats',
            'ventesParJour',
            'ventesCategories',
            'topEvenements',
            'paiementsParReseau',
            'activiteParJourSemaine',
            'resumeFinancier',
            'bilanEvenements',
            'paiementsEchoues',
            'periode',
            'periodeGraphique'
        ))->with('commissionPct', \App\Services\CommissionAcheteur::taux());
    }

    // Calcule les statistiques principales avec évolution par rapport à la période précédente
    private function computeStats($query, $prevQuery, string $periode): array
    {
        $currentTickets = $query->where('statut_paiement', 'payé')->get();
        $prevTickets = $prevQuery->where('statut_paiement', 'payé')->get();

        $ticketsVendus = $currentTickets->count();
        $prevVendus = $prevTickets->count();
        $revenus = $currentTickets->sum('montant');
        $prevRevenus = $prevTickets->sum('montant');

        $scannes = $currentTickets->where('utilise', true)->count();
        $totalPayes = $ticketsVendus;
        $tauxScan = $totalPayes > 0 ? round(($scannes / $totalPayes) * 100, 1) : 0;

        $echecs = Ticket::where('created_at', '>=', $this->ventesChart->startDate($periode))
            ->where('statut_paiement', '!=', 'payé')
            ->count();
        $totalTentatives = $ticketsVendus + $echecs;
        $tauxEchec = $totalTentatives > 0 ? round(($echecs / $totalTentatives) * 100, 1) : 0;

        return [
            'tickets_vendus' => $ticketsVendus,
            'tickets_vendus_evolution' => $this->evolution($prevVendus, $ticketsVendus),
            'revenus' => $revenus,
            'revenus_evolution' => $this->evolution($prevRevenus, $revenus),
            'taux_scan' => $tauxScan,
            'taux_echec' => $tauxEchec,
            'periode_label' => $this->getPeriodeLabel($periode),
            'periode_graphique' => $this->ventesChart->libellePeriode($periode),
        ];
    }

    // Calcule le pourcentage d'évolution entre deux valeurs
    private function evolution($previous, $current): float
    {
        if ($previous == 0) {
            return $current > 0 ? 100.0 : 0.0;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }

    // Retourne le libellé de la période sélectionnée
    private function getPeriodeLabel(string $periode): string
    {
        return match ($periode) {
            '7' => '7 jours',
            '30' => '30 jours',
            '90' => '3 mois',
            'annee' => 'Cette annee',
            default => 'Tout',
        };
    }

    // Top 4 des événements par nombre de tickets vendus
    private function getTopEvenements($evenementsIds): \Illuminate\Database\Eloquent\Collection
    {
        return Evenement::select('evenement.*')
            ->whereIn('evenement.id', $evenementsIds)
            ->selectSub(
                function ($query) {
                    $query->selectRaw('COUNT(*)')
                        ->from('ticket')
                        ->whereColumn('ticket.evenement_id', 'evenement.id')
                        ->where('ticket.statut_paiement', 'payé');
                },
                'nb_tickets'
            )
            ->orderByDesc('nb_tickets')
            ->limit(4)
            ->get();
    }

    // Répartition des paiements par opérateur mobile
    private function getPaiementsParReseau(\Carbon\Carbon $startDate, $evenementsIds): array
    {
        $base = Ticket::whereIn('evenement_id', $evenementsIds)->where('statut_paiement', 'payé')
            ->where('created_at', '>=', $startDate);

        $total = (clone $base)->count();

        $reseau = (clone $base)
            ->where('type_paiement', 'mobile_money')
            ->select('methode_paiement', DB::raw('COUNT(*) as total'), DB::raw('SUM(montant) as montant'))
            ->groupBy('methode_paiement')
            ->get()
            ->keyBy('methode_paiement');

        $reseaux = [
            'mtn' => [
                'label' => 'MTN MoMo',
                'count' => (int) ($reseau->get('mtn')->total ?? 0),
                'montant' => (int) ($reseau->get('mtn')->montant ?? 0),
                'percentage' => 0,
            ],
            'moov' => [
                'label' => 'Moov Money',
                'count' => (int) ($reseau->get('moov')->total ?? 0),
                'montant' => (int) ($reseau->get('moov')->montant ?? 0),
                'percentage' => 0,
            ],
            'celtiis' => [
                'label' => 'Celtiis',
                'count' => (int) ($reseau->get('celtiis')->total ?? 0),
                'montant' => (int) ($reseau->get('celtiis')->montant ?? 0),
                'percentage' => 0,
            ],
            'autres' => [
                'label' => 'Autres / Indéterminé',
                'count' => (int) $reseau->reject(fn ($data, $key) => in_array($key, ['mtn', 'moov', 'celtiis']))->sum('total'),
                'montant' => (int) $reseau->reject(fn ($data, $key) => in_array($key, ['mtn', 'moov', 'celtiis']))->sum('montant'),
                'percentage' => 0,
            ],
        ];

        foreach ($reseaux as $key => $value) {
            $reseaux[$key]['percentage'] = $total > 0
                ? round(($value['count'] / $total) * 100, 1)
                : 0;
        }

        return $reseaux;
    }

    // Activité de ventes par jour de la semaine
    private function getActiviteParJourSemaine(\Carbon\Carbon $startDate, $evenementsIds): array
    {
        $jours = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

        $data = Ticket::whereIn('evenement_id', $evenementsIds)->where('statut_paiement', 'payé')
            ->where('created_at', '>=', $startDate)
            ->select(
                DB::raw('DAYOFWEEK(created_at) as jour'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('jour')
            ->pluck('total', 'jour');

        $result = [];
        foreach ($jours as $index => $label) {
            $dayNum = $index + 2;
            if ($dayNum > 7) $dayNum = 1;
            $result[] = [
                'label' => $label,
                'total' => (int) $data->get($dayNum, 0),
            ];
        }

        return $result;
    }

    // Bilan de chaque événement (toutes périodes) : statut, chiffres et
    // situation du retrait. Les événements passés et soldés n'apparaissent
    // plus sur le tableau de bord mais restent consultables ici.
    private function getBilanParEvenement(): \Illuminate\Support\Collection
    {
        $user = Auth::user();
        if (! $user) {
            return collect();
        }

        $bilan = app(\App\Services\BilanFinancier::class);

        return app(\App\Services\SoldeParEvenement::class)->pourOrganisateur($user)
            ->map(function (array $l) use ($bilan) {
                $e = $l['evenement'];
                $b = $bilan->pourEvenements(collect([$e]));
                $etat = $e->etatPourAgents()['etat'];

                return [
                    'evenement' => $e,
                    'etat' => $l['passe'] ? 'termine' : $etat,
                    'billets' => $b['ventes_nb'],
                    'revenus' => $b['ventes'],
                    'commission' => $b['commission_organisateur'],
                    'net' => $b['ventes'] - $b['commission_organisateur'] - $b['commission_affiliation'],
                    'a_retirer' => $l['net'],
                    'retire' => $l['retire'],
                    'solde' => $l['solde'],
                ];
            })
            ->sortByDesc(fn ($l) => $l['evenement']->date_event?->timestamp ?? 0)
            ->values();
    }

    // Résumé financier avec commissions et remboursements
    private function getResumeFinancier(\Carbon\Carbon $startDate, $evenementsIds): array
    {
        $tickets = Ticket::whereIn('evenement_id', $evenementsIds)
            ->where('statut_paiement', 'payé')
            ->where('created_at', '>=', $startDate)
            ->with('evenement')
            ->get();

        $revenusBruts = $tickets->sum('montant');
        $gratuits = $tickets->where('montant', '<', 100)->count();
        $evenements = Evenement::whereIn('id', $evenementsIds)->with('user')->get()->keyBy('id');
        // Seule la part à la charge de l'organisateur est déduite de ses recettes.
        $commissionAcheteur = \App\Services\CommissionAcheteur::surCollection($tickets);
        $commissionOrganisateur = \App\Services\CommissionAcheteur::surCollectionOrganisateur($tickets)
            + \App\Services\CommissionAcheteur::conserveeSurRembourses($evenements, $startDate)->sum();
        $remboursements = Ticket::whereIn('evenement_id', $evenementsIds)
            ->where('statut_paiement', 'remboursé')
            ->where('created_at', '>=', $startDate)
            ->sum('montant');
        // Les revenus bruts ne comptent que les billets payés : les remboursés en
        // sont déjà exclus, les déduire encore les compterait deux fois.
        // PaxEvent ne reverse que ce qu'il a encaissé : les espèces et les billets
        // physiques sont déjà entre les mains de l'organisateur.
        $encaisseDirect = (float) $tickets->filter(fn (Ticket $t) => $t->lot_physique_id !== null
            || in_array($t->methode_paiement, ['cash', 'especes'], true))->sum('montant');
        // Même règle que User::soldeRetrait() : dues sauf si annulées.
        $commissionAffiliation = (float) \App\Models\AffiliateCommission::whereIn('evenement_id', $evenementsIds)
            ->where('statut', '!=', 'annule')
            ->whereHas('ticket', fn ($q) => $q->where('created_at', '>=', $startDate))
            ->sum('montant');
        $commissionPhysique = (float) \App\Models\LotPhysique::whereIn('evenement_id', $evenementsIds)
            ->whereNotNull('reference_paiement')
            ->whereNotNull('fedapay_transaction_id')
            ->where('created_at', '>=', $startDate)
            ->sum('commission_ajustee');
        $net = max(0, round($revenusBruts - $encaisseDirect - $commissionOrganisateur
            - $commissionAffiliation - $commissionPhysique, 2));

        return [
            'revenus_bruts' => $revenusBruts,
            'gratuits' => $gratuits,
            'commission_acheteur' => $commissionAcheteur,
            'commission_organisateur' => $commissionOrganisateur,
            // Un seul taux : affiché tel quel ; plusieurs : « taux par événement »
            'commission_taux' => \App\Services\CommissionAcheteur::taux(),
            'commission_taux_multiples' => false,
            'encaisse_direct' => $encaisseDirect,
            'commission_affiliation' => $commissionAffiliation,
            'commission_physique' => $commissionPhysique,
            'remboursements' => $remboursements,
            'net_reverser' => $net,
        ];
    }
}
