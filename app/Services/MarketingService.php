<?php

namespace App\Services;

use App\Models\MarketingAchat;
use App\Models\MarketingUtilisation;
use Illuminate\Support\Facades\DB;

/**
 * Packs marketing : tarifs, soldes de crédits et suivi de consommation.
 * L'envoi effectif (API SMS/email) n'est pas encore branché.
 */
class MarketingService
{
    public static function packSms(string $cle): ?array
    {
        $pack = config('marketing.sms.'.$cle);

        return is_array($pack) ? $pack : null;
    }

    public static function packEmail(): array
    {
        return [
            'label' => 'Pack Email 2 000',
            'quantite' => (int) config('marketing.email.quantite', 2000),
            'prix' => (float) config('marketing.email.prix_forfait', 5000),
        ];
    }

    /** La transaction FedaPay concerne-t-elle un pack marketing ? */
    public static function estTransactionMarketing(?array $transaction): bool
    {
        $metadata = $transaction['custom_metadata'] ?? null;

        return is_array($metadata) && ($metadata['type'] ?? null) === 'marketing';
    }

    /**
     * Crédite le pack payé par cette transaction. $transaction doit venir de
     * l'API FedaPay, jamais de l'URL ni du corps d'un webhook. Idempotent :
     * renvoie la commande payée, ou null si le paiement n'est pas prouvé.
     */
    public static function confirmer(?array $transaction): ?MarketingAchat
    {
        $transactionId = (string) ($transaction['id'] ?? '');
        $statut = strtolower(trim((string) ($transaction['status'] ?? '')));

        if ($transactionId === ''
            || ! in_array($statut, FedapayService::STATUTS_APPROUVES, true)
            || ! self::estTransactionMarketing($transaction)) {
            return null;
        }

        // La référence est inscrite dans la transaction à sa création : une
        // transaction ne peut donc payer que sa propre commande.
        $reference = (string) ($transaction['custom_metadata']['reference'] ?? '');

        return DB::transaction(function () use ($transaction, $transactionId, $reference) {
            $achat = MarketingAchat::where('reference_paiement', $reference)->lockForUpdate()->first();

            if (! $achat || abs((float) ($transaction['amount'] ?? 0) - (float) $achat->montant) >= 1) {
                return null;
            }

            if (! $achat->estPaye()) {
                $achat->update([
                    'statut' => MarketingAchat::STATUT_PAYE,
                    'fedapay_transaction_id' => $transactionId,
                ]);
            }

            return $achat;
        });
    }

    /** Crédits achetés et consommés par type. */
    public static function solde(int $userId, string $type): array
    {
        $achetes = (int) MarketingAchat::where('user_id', $userId)
            ->where('type', $type)
            ->where('statut', MarketingAchat::STATUT_PAYE)
            ->sum('quantite');

        $utilises = (int) MarketingUtilisation::where('user_id', $userId)
            ->where('type', $type)
            ->sum('quantite');

        return [
            'achetes' => $achetes,
            'utilises' => $utilises,
            'restants' => max(0, $achetes - $utilises),
        ];
    }

    /** Enregistre une consommation (appelé plus tard par l'envoi réel). */
    public static function consommer(int $userId, string $type, int $quantite, ?int $evenementId = null, ?string $detail = null): MarketingUtilisation
    {
        return MarketingUtilisation::create([
            'user_id' => $userId,
            'evenement_id' => $evenementId,
            'type' => $type,
            'quantite' => $quantite,
            'detail' => $detail,
        ]);
    }
}
