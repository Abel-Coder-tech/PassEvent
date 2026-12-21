<?php

namespace App\Services;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\AffiliateEventLink;
use App\Models\AffiliatePayout;
use App\Models\AffiliateReferral;
use App\Models\Evenement;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

/**
 * Moteur de calcul des commissions d'affiliation.
 *
 * Seul le co-parrainage (mécanisme B) est conservé.
 * Pourcentage fixé par l'organisateur pour chaque événement ouvert au co-parrainage,
 * sur chaque vente payée dont le billet est rattaché au lien de l'affilié.
 * Les frais sont à la charge de l'organisateur, comme avant.
 *
 * Sont exclus : événements gratuits, billets physiques (lots QR) et ventes dont
 * le montant est nul.
 */
class AffiliationService
{
    // Part de la commission rendue à l'acheteur, pour les co-parrainages ouverts
    // depuis la mise en place du cashback (voir Evenement::partCashback()).
    public const PART_CASHBACK = 0.25;

    /** Cashback acheteur (points de %) pour un taux de commission donné. */
    public static function tauxCashback(float $tauxCommission, float $part = self::PART_CASHBACK): float
    {
        return round(max(0.0, $tauxCommission) * $part, 2);
    }

    /** Ce que l'affilié touche réellement (points de %), cashback déduit. */
    public static function tauxNetAffilie(float $tauxCommission, float $part = self::PART_CASHBACK): float
    {
        return round(max(0.0, $tauxCommission) - self::tauxCashback($tauxCommission, $part), 2);
    }

    /**
     * Répartit le pot de commission entre l'affilié et l'acheteur.
     * Le cashback est prélevé sur la commission, jamais en plus pour l'organisateur.
     *
     * @return array{brut: float, cashback: float, net: float, taux_net: float}
     */
    public static function repartir(float $base, float $tauxCommission, float $tauxCashback): array
    {
        $tauxCashback = max(0.0, min($tauxCashback, $tauxCommission));
        $brut = round($base * $tauxCommission / 100, 2);
        $cashback = round($base * $tauxCashback / 100, 2);
        $net = round($brut - $cashback, 2);

        return [
            'brut' => $brut,
            'cashback' => $cashback,
            'net' => $net,
            'taux_net' => round($tauxCommission - $tauxCashback, 2),
        ];
    }

    // Conservé pour compatibilité avec d'anciennes écritures si nécessaire.
    public const PART_PARRAINAGE_DIRECT = 20.0;

    // Délai de maturation après la date de l'événement (couvre les remboursements).
    public const DELAI_MATURATION_HEURES = 6;

    /**
     * Point d'entrée appelé dès qu'un billet passe à « payé ».
     * Idempotent : la contrainte unique (ticket_id, type) empêche tout doublon.
     */
    public function enregistrerPourTicket(Ticket $ticket): void
    {
        if ($ticket->statut_paiement !== 'payé') {
            return;
        }

        // Billets physiques (lots de QR codes) : jamais de commission d'affiliation.
        if ($ticket->lot_physique_id) {
            return;
        }

        $evenement = $ticket->evenement;
        if (! $evenement || $evenement->gratuit) {
            return;
        }

        $base = (float) $ticket->montant + (float) $ticket->cashback_montant;
        if ($base <= 0) {
            return;
        }

        DB::transaction(function () use ($ticket, $evenement, $base) {
            $this->creerCoParrainage($ticket, $evenement, $base);
        });
    }

    /**
     * Co-parrainage : le billet a été acheté via le lien d'un affilié.
     */
    private function creerCoParrainage(Ticket $ticket, Evenement $evenement, float $base): void
    {
        if (! $ticket->affiliate_event_link_id) {
            return;
        }

        $lien = AffiliateEventLink::whereKey($ticket->affiliate_event_link_id)
            ->where('evenement_id', $evenement->id)
            ->where('actif', true)
            ->first();

        if (! $lien || (float) $lien->pourcentage <= 0) {
            return;
        }

        // Anti-auto-parrainage : pas de commission ni de cashback si l'acheteur
        // est l'affilié lui-même.
        $affiliate = $lien->affiliate;
        if ($affiliate && $ticket->email_acheteur
            && strtolower(trim((string) $ticket->email_acheteur)) === strtolower(trim((string) $affiliate->email))) {
            return;
        }

        // Taux et cashback sont ceux de l'achat : ils ne dépendent pas des
        // réglages modifiés entre la réservation et le paiement.
        $taux = (float) ($ticket->affiliation_pourcentage ?? $lien->pourcentage);
        $brut = round($base * $taux / 100, 2);
        $cashback = min($brut, (float) $ticket->cashback_montant);
        $net = round($brut - $cashback, 2);
        if ($net <= 0) {
            return;
        }

        $this->creerCommission(
            $ticket,
            $lien->affiliate_id,
            AffiliateCommission::TYPE_CO_PARRAINAGE,
            $base,
            round($net / $base * 100, 2),
            $net,
            $evenement,
            $lien->id,
            $cashback
        );
    }

    /**
     * Crée la commission (une seule par billet et par type) et rafraîchit les soldes.
     */
    private function creerCommission(
        Ticket $ticket,
        int $affiliateId,
        string $type,
        float $baseMontant,
        float $pourcentage,
        float $montant,
        Evenement $evenement,
        ?int $lienId,
        float $cashbackMontant = 0
    ): void {
        $commission = AffiliateCommission::firstOrCreate(
            ['ticket_id' => $ticket->id, 'type' => $type],
            [
                'affiliate_id' => $affiliateId,
                'evenement_id' => $evenement->id,
                'affiliate_event_link_id' => $lienId,
                'base_montant' => $baseMontant,
                'pourcentage' => $pourcentage,
                'montant' => $montant,
                'cashback_montant' => $cashbackMontant,
                'statut' => 'en_attente',
                'disponible_le' => $this->dateMaturation($evenement),
            ]
        );

        if ($commission->wasRecentlyCreated && ($affiliate = Affiliate::find($affiliateId))) {
            $this->recalculerSoldes($affiliate);
        }
    }

    /**
     * Annule les commissions d'un billet qui n'est plus payé (annulation, remboursement).
     * Les commissions déjà réservées par une demande de reversement ne sont pas touchées.
     */
    public function annulerPourTicket(Ticket $ticket): void
    {
        $commissions = AffiliateCommission::where('ticket_id', $ticket->id)
            ->whereIn('statut', ['en_attente', 'disponible'])
            ->get();

        $affectes = [];
        foreach ($commissions as $commission) {
            // Déjà engagée dans un reversement : on la laisse au traitement manuel.
            if ($commission->affiliate_payout_id) {
                continue;
            }

            $commission->update(['statut' => 'annule']);
            $affectes[$commission->affiliate_id] = true;
        }

        foreach (array_keys($affectes) as $affiliateId) {
            if ($affiliate = Affiliate::find($affiliateId)) {
                $this->recalculerSoldes($affiliate);
            }
        }
    }

    /**
     * Plus utilisé : seul le co-parrainage est conservé.
     */
    public function lierPremierEvenement(Evenement $evenement): void
    {
        // Conservé pour compatibilité, sans effet.
    }

    /**
     * Libère les commissions arrivées à maturité (événement terminé + délai).
     *
     * @return int nombre de commissions libérées
     */
    public function libererEcheues(): int
    {
        $commissions = AffiliateCommission::where('statut', 'en_attente')
            ->whereNotNull('disponible_le')
            ->where('disponible_le', '<=', now())
            ->get();

        $affectes = [];
        foreach ($commissions as $commission) {
            $commission->update(['statut' => 'disponible']);
            $affectes[$commission->affiliate_id] = true;
        }

        foreach (array_keys($affectes) as $affiliateId) {
            if ($affiliate = Affiliate::find($affiliateId)) {
                $this->recalculerSoldes($affiliate);
            }
        }

        return $commissions->count();
    }

    /**
     * Crée une demande de reversement en réservant les commissions disponibles.
     * Le montant réellement reversé peut être légèrement supérieur au montant
     * demandé afin de ne jamais payer une commission partiellement.
     */
    public function creerDemandeReversement(Affiliate $affiliate, float $montantDemande): AffiliatePayout
    {
        if ($montantDemande <= 0) {
            throw new \InvalidArgumentException('Le montant du reversement doit être supérieur à zéro.');
        }

        return DB::transaction(function () use ($affiliate, $montantDemande) {
            $affiliate = Affiliate::whereKey($affiliate->id)->lockForUpdate()->firstOrFail();

            $this->recalculerSoldes($affiliate);

            if ($montantDemande > (float) $affiliate->solde_disponible) {
                throw new \InvalidArgumentException('Le montant demandé dépasse votre solde disponible.');
            }

            $commissions = $affiliate->commissions()
                ->where('statut', 'disponible')
                ->whereNull('affiliate_payout_id')
                ->orderBy('disponible_le')
                ->orderBy('id')
                ->get();

            if ($commissions->isEmpty()) {
                throw new \InvalidArgumentException('Aucune commission disponible pour un reversement.');
            }

            $payout = $affiliate->payouts()->create([
                'montant' => 0,
                'operateur' => $affiliate->operateur_paiement,
                'numero_paiement' => $affiliate->numero_paiement,
                'titulaire' => $affiliate->titulaire_paiement,
                'statut' => 'demande',
            ]);

            $cumul = 0.0;
            foreach ($commissions as $commission) {
                if ($cumul >= $montantDemande) {
                    break;
                }
                $commission->update(['affiliate_payout_id' => $payout->id]);
                $cumul += (float) $commission->montant;
            }

            $payout->update(['montant' => round($cumul, 2)]);
            $this->recalculerSoldes($affiliate);

            return $payout->fresh();
        });
    }

    /**
     * Passe une demande en cours de traitement.
     */
    public function approuverReversement(AffiliatePayout $payout): bool
    {
        $updated = AffiliatePayout::whereKey($payout->id)
            ->where('statut', 'demande')
            ->update(['statut' => 'en_cours', 'traite_le' => now()]);

        return (bool) $updated;
    }

    /**
     * Confirme le paiement : les commissions réservées passent à « payé ».
     */
    public function confirmerReversement(AffiliatePayout $payout): bool
    {
        return DB::transaction(function () use ($payout) {
            $updated = AffiliatePayout::whereKey($payout->id)
                ->where('statut', 'en_cours')
                ->update(['statut' => 'paye', 'traite_le' => now()]);

            if (! $updated) {
                return false;
            }

            AffiliateCommission::where('affiliate_payout_id', $payout->id)
                ->where('statut', 'disponible')
                ->update(['statut' => 'paye', 'paye_le' => now()]);

            $payout->refresh();
            if ($affiliate = $payout->affiliate) {
                $this->recalculerSoldes($affiliate);
            }

            return true;
        });
    }

    /**
     * Rejette une demande : les commissions redeviennent disponibles.
     */
    public function rejeterReversement(AffiliatePayout $payout, ?string $note = null): bool
    {
        if (! in_array($payout->statut, ['demande', 'en_cours'], true)) {
            return false;
        }

        return DB::transaction(function () use ($payout, $note) {
            $payout->update([
                'statut' => 'refuse',
                'note' => $note ?? $payout->note,
                'traite_le' => now(),
            ]);

            AffiliateCommission::where('affiliate_payout_id', $payout->id)
                ->where('statut', 'disponible')
                ->update(['affiliate_payout_id' => null]);

            if ($affiliate = $payout->affiliate) {
                $this->recalculerSoldes($affiliate);
            }

            return true;
        });
    }

    /**
     * Recalcule les soldes de l'affilié à partir de ses commissions.
     * Une commission réservée par une demande de reversement n'est plus disponible.
     */
    public function recalculerSoldes(Affiliate $affiliate): void
    {
        $total = (float) $affiliate->commissions()->where('statut', '!=', 'annule')->sum('montant');
        $attente = (float) $affiliate->commissions()->where('statut', 'en_attente')->sum('montant');
        $disponible = (float) $affiliate->commissions()
            ->where('statut', 'disponible')
            ->whereNull('affiliate_payout_id')
            ->sum('montant');

        $affiliate->update([
            'total_gagne' => round($total, 2),
            'solde_en_attente' => round($attente, 2),
            'solde_disponible' => round(max(0, $disponible), 2),
        ]);
    }

    /**
     * Identifiant du premier événement publié/terminé de l'organisateur.
     */
    private function premierEvenementId(int $organisateurId, int $evenementCourantId): ?int
    {
        $premier = Evenement::where('user_id', $organisateurId)
            ->whereIn('statut', ['publié', 'terminé'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->first();

        // Si l'événement courant est le seul publié, il est bien le premier.
        return $premier?->id ?? $evenementCourantId;
    }

    /**
     * Date à laquelle la commission devient disponible.
     */
    private function dateMaturation(Evenement $evenement): \Illuminate\Support\Carbon
    {
        $date = $evenement->date_event
            ? $evenement->date_event->copy()->addHours(self::DELAI_MATURATION_HEURES)
            : now();

        return $date->isPast() ? now() : $date;
    }
}
