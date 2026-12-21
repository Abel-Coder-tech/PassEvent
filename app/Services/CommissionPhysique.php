<?php

namespace App\Services;

use App\Models\Evenement;
use App\Models\LotPhysique;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

/**
 * Grille des tickets physiques (papier / bracelets).
 *
 *  - capacité déclarée < 500  -> 3 % par ticket généré ;
 *  - capacité déclarée >= 500 -> 2 % (taux provisoire) ;
 *  - à la clôture, si moins de 500 billets ont réellement été générés,
 *    les lots provisoires passent à 3 % et l'écart est régularisé sur le
 *    solde retirable de l'organisateur ;
 *  - impression : 265 F par feuille A4 (selon le format), 150 F par bracelet
 *    Tyvek, dès une unité ; NFC sur devis (non facturé automatiquement).
 */
class CommissionPhysique
{
    /**
     * Taux applicable au nième billet généré de l'événement :
     * 3 % pour les 500 premiers, 2 % au-delà.
     */
    public static function tauxPourRang(int $rang): float
    {
        return $rang <= LotPhysique::SEUIL_GRAND_EVENEMENT
            ? LotPhysique::TAUX_PETIT_EVENEMENT
            : LotPhysique::TAUX_GRAND_EVENEMENT;
    }

    /**
     * Calcule la commission d'un lot selon les billets déjà générés.
     * Retourne le montant, le détail des tranches et le taux effectif.
     *
     * @return array{montant: float, tranches: array<int, array{quantite: int, taux: float, montant: float}>, taux_effectif: float}
     */
    public static function pourLot(int $dejaGeneres, int $quantite, float $prixUnitaire): array
    {
        $tranches = [];
        $montant = 0.0;

        for ($i = 0; $i < $quantite; $i++) {
            $rang = $dejaGeneres + $i + 1;
            $taux = self::tauxPourRang($rang);
            $part = round($prixUnitaire * $taux / 100, 2);
            $montant = round($montant + $part, 2);

            $cle = (string) $taux;
            if (! isset($tranches[$cle])) {
                $tranches[$cle] = ['quantite' => 0, 'taux' => $taux, 'montant' => 0.0];
            }
            $tranches[$cle]['quantite']++;
            $tranches[$cle]['montant'] = round($tranches[$cle]['montant'] + $part, 2);
        }

        $tranches = array_values($tranches);

        return [
            'montant' => $montant,
            'tranches' => $tranches,
            'taux_effectif' => $quantite > 0 && $prixUnitaire > 0
                ? round($montant / ($prixUnitaire * $quantite) * 100, 2)
                : 0.0,
        ];
    }

    /** Nombre de billets physiques déjà générés (ou réservés) pour un événement. */
    public static function dejaGeneres(int $evenementId): int
    {
        return (int) \App\Models\Ticket::where('evenement_id', $evenementId)
            ->whereNotNull('lot_physique_id')
            ->where(fn ($q) => $q->whereNull('annule')->orWhere('annule', false))
            ->count();
    }

    /** Taux initial déduit de la capacité déclarée. */
    public static function tauxInitial(Evenement $evenement): float
    {
        return (int) $evenement->capacite >= LotPhysique::SEUIL_GRAND_EVENEMENT
            ? LotPhysique::TAUX_GRAND_EVENEMENT
            : LotPhysique::TAUX_PETIT_EVENEMENT;
    }

    public static function estProvisoire(Evenement $evenement): bool
    {
        return self::tauxInitial($evenement) === LotPhysique::TAUX_GRAND_EVENEMENT;
    }

    /** Nombre de billets tenus sur une feuille selon le format configuré. */
    public static function billetsParFeuille(array $format): int
    {
        if (! empty($format['colonnes']) && ! empty($format['lignes'])) {
            return max(1, (int) $format['colonnes'] * (int) $format['lignes']);
        }

        $largeur = max(1.0, (float) ($format['largeur'] ?? 137));
        $hauteur = max(1.0, (float) ($format['hauteur'] ?? 49));
        $portrait = ($format['orientation'] ?? 'landscape') === 'portrait';

        $colonnes = max(1, (int) floor(($portrait ? 202 : 289) / $largeur));
        $lignes = max(1, (int) floor(($portrait ? 289 : 202) / $hauteur));

        return $colonnes * $lignes;
    }

    /** Coût d'impression d'un lot (hors commission). */
    public static function coutImpression(string $formatCle, array $format, int $quantite): float
    {
        if ($quantite <= 0) {
            return 0.0;
        }

        if ($formatCle === LotPhysique::FORMAT_BRACELET) {
            return round($quantite * LotPhysique::PRIX_BRACELET_TYVEEK, 2);
        }

        $feuilles = (int) ceil($quantite / self::billetsParFeuille($format));

        return round($feuilles * LotPhysique::PRIX_FEUILLE_A4, 2);
    }

    public static function coutImpressionLot(LotPhysique $lot): float
    {
        return self::coutImpression(
            (string) $lot->format,
            $lot->formatDetails(),
            (int) $lot->quantite
        );
    }

    /** Total à payer à la génération : commission + impression. */
    public static function totalPaiement($lots): float
    {
        $total = 0.0;
        foreach ($lots as $lot) {
            $total += (float) $lot->montant_commission + (float) $lot->montant_impression;
        }

        return round($total, 2);
    }

    /**
     * Révision à la clôture de l'événement. Idempotente.
     * Les lots dont le taux a été forcé manuellement ne sont pas révisés.
     */
    public static function appliquerRevision(Evenement $evenement): void
    {
        $lots = LotPhysique::where('evenement_id', $evenement->id)
            ->where('commission_provisoire', true)
            ->whereNull('commission_revisee_le')
            ->get();

        if ($lots->isEmpty()) {
            return;
        }

        $reel = (int) Ticket::where('evenement_id', $evenement->id)
            ->whereNotNull('lot_physique_id')
            ->where(fn ($q) => $q->whereNull('annule')->orWhere('annule', false))
            ->count();

        DB::transaction(function () use ($lots, $reel) {
            foreach ($lots as $lot) {
                $ajustement = 0.0;
                if ($reel < LotPhysique::SEUIL_GRAND_EVENEMENT) {
                    $valeur = (float) Ticket::where('lot_physique_id', $lot->id)
                        ->where(fn ($q) => $q->whereNull('annule')->orWhere('annule', false))
                        ->sum('montant');
                    $ajustement = round($valeur * (
                        LotPhysique::TAUX_PETIT_EVENEMENT - LotPhysique::TAUX_GRAND_EVENEMENT
                    ) / 100, 2);
                }

                $lot->update([
                    'commission_pourcentage' => $reel < LotPhysique::SEUIL_GRAND_EVENEMENT
                        ? LotPhysique::TAUX_PETIT_EVENEMENT
                        : LotPhysique::TAUX_GRAND_EVENEMENT,
                    'commission_ajustee' => $ajustement,
                    'commission_provisoire' => false,
                    'commission_revisee_le' => now(),
                ]);
            }
        });
    }
}
