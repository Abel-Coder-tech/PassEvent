<?php

namespace App\Services;

use App\Models\AffiliateCommission;
use App\Models\Evenement;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Support\Collection;

/**
 * Situation de chaque événement d'un organisateur : passé ou non, montant
 * retirable qu'il a généré, et s'il est « soldé ».
 *
 * Un retrait porte sur le solde global de l'organisateur, pas sur un
 * événement : les retraits PAYÉS sont imputés aux événements du plus ancien
 * au plus récent (premier entré, premier sorti). Un événement passé dont
 * l'argent est entièrement retiré est « soldé » : il quitte le tableau de
 * bord et reste consultable dans Statistiques.
 */
class SoldeParEvenement
{
    private const ESPECES = ['cash', 'especes'];

    /**
     * @return Collection<int, array{evenement: Evenement, passe: bool, net: float, retire: float, solde: bool}>
     *                                                                                                            indexée par id d'événement
     */
    public function pourOrganisateur(User $user): Collection
    {
        $evenements = Evenement::where('user_id', $user->id)->with('dates')->get();
        if ($evenements->isEmpty()) {
            return collect();
        }
        $ids = $evenements->pluck('id');

        // Mêmes règles que User::soldeRetrait() : Mobile Money encaissé par
        // PaxEvent, moins la commission (y compris celle due sur les espèces)
        // et les commissions d'affiliation.
        $ventes = Ticket::whereIn('evenement_id', $ids)
            ->where('statut_paiement', 'payé')
            ->whereNull('lot_physique_id')
            ->selectRaw('evenement_id')
            ->selectRaw('SUM(CASE WHEN methode_paiement IN (?, ?) THEN 0 ELSE montant END) as mobile', self::ESPECES)
            // Commission due sur le prix avant cashback (ventes en ligne uniquement)
            ->selectRaw('SUM(CASE WHEN affiliation_pourcentage IS NULL OR methode_paiement IN (?, ?) THEN 0 ELSE cashback_montant END) as cashback', self::ESPECES)
            ->selectRaw('SUM(montant) as total')
            ->groupBy('evenement_id')
            ->get()
            ->keyBy('evenement_id');

        $conservees = CommissionAcheteur::conserveeSurRembourses($evenements);

        $affiliation = AffiliateCommission::whereIn('evenement_id', $ids)
            ->where('statut', '!=', 'annule')
            ->selectRaw('evenement_id, SUM(montant) as total')
            ->groupBy('evenement_id')
            ->pluck('total', 'evenement_id');

        $restantARetirer = (float) Withdrawal::where('user_id', $user->id)->where('status', 'payé')->sum('montant');

        // Du plus ancien au plus récent (fin de la dernière session)
        $lignes = $evenements
            ->sortBy(fn (Evenement $e) => $e->finVente()?->timestamp ?? PHP_INT_MAX)
            ->map(function (Evenement $e) use ($ventes, $affiliation, $conservees) {
                $v = $ventes->get($e->id);
                // Commission à la charge de l'organisateur : sa part sur le Mobile
                // Money ; sur les espèces, tout (4 %, ou le taux de l'ancien régime).
                $mobile = (float) ($v->mobile ?? 0);
                $cash = max(0, (float) ($v->total ?? 0) - $mobile);
                $part = CommissionAcheteur::partOrganisateur($e);
                $partEspeces = $e->commissionNouvelleRegle() ? CommissionAcheteur::taux() : $part;
                $net = $mobile
                    - (($mobile + (float) ($v->cashback ?? 0)) * $part + $cash * $partEspeces) / 100
                    - (float) ($conservees[$e->id] ?? 0)
                    - (float) ($affiliation[$e->id] ?? 0);

                return ['evenement' => $e, 'passe' => $e->evenementPasse(), 'net' => round(max(0, $net), 2)];
            });

        $resultat = collect();
        foreach ($lignes as $ligne) {
            $retire = min($ligne['net'], $restantARetirer);
            $restantARetirer -= $retire;
            $ligne['retire'] = round($retire, 2);
            // Soldé : tout l'argent retirable de l'événement a été versé (ou il n'y en avait pas)
            $ligne['solde'] = $ligne['net'] - $retire < 1;
            $resultat[$ligne['evenement']->id] = $ligne;
        }

        return $resultat;
    }

    /** Événements encore suivis sur le tableau de bord : non passés, ou passés mais pas encore soldés. */
    public function idsTableauDeBord(User $user): Collection
    {
        return $this->pourOrganisateur($user)
            ->reject(fn (array $l) => $l['passe'] && $l['solde'])
            ->keys()
            ->values();
    }
}
