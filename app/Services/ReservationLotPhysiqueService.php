<?php

namespace App\Services;

use App\Models\Evenement;
use App\Models\LotPhysique;
use App\Models\Tarif;
use App\Models\Ticket;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Les billets physiques des lots de la plateforme occupent une place dès la
 * commande, comme une réservation en ligne. Les places sont libérées si le
 * paiement n'aboutit pas (lot supprimé) ou si la réservation expire (24 h).
 */
class ReservationLotPhysiqueService
{
    public const DUREE_RESERVATION_HEURES = 24;

    /**
     * Crée les billets réservés correspondant aux lots en attente de paiement.
     * À appeler dans la transaction qui crée les lots, après leur insertion.
     *
     * @param  Collection<int, LotPhysique>  $lots
     */
    public function reserver(Evenement $evenement, Collection $lots): void
    {
        foreach ($lots as $lot) {
            $verrou = Evenement::whereKey($evenement->id)->lockForUpdate()->firstOrFail();
            $tarif = Tarif::whereKey($lot->tarif_id)->lockForUpdate()->firstOrFail();
            $verrou->resetCachesCapacite();

            $quantite = (int) $lot->quantite;
            $places = $verrou->placesRestantesPourTarif($tarif);

            if ($places < $quantite) {
                throw ValidationException::withMessages([
                    'quantites' => "Places insuffisantes pour « {$tarif->nom} ». Il ne reste que {$places} place(s).",
                ]);
            }

            if ($tarif->quantite_disponible !== null) {
                $stock = $tarif->stockRestant();

                if ($stock < $quantite) {
                    throw ValidationException::withMessages([
                        'quantites' => "Quantité restante insuffisante pour « {$tarif->nom} ». Il n'en reste que {$stock}.",
                    ]);
                }
            }

            for ($i = 0; $i < $quantite; $i++) {
                Ticket::create([
                    'evenement_id' => $verrou->id,
                    'tarif_id' => $tarif->id,
                    'evenement_date_id' => $tarif->evenement_date_id,
                    'lot_physique_id' => $lot->id,
                    'source' => 'physique',
                    'compte_capacite' => true,
                    'code_unique' => Ticket::genererCodeReservation(),
                    'qr_signature' => hash_hmac('sha256', Str::random(32), config('app.key') ?? 'fallback'),
                    'email_acheteur' => null,
                    'telephone_acheteur' => null,
                    'nom_acheteur' => null,
                    'nom_tarif' => $tarif->nom,
                    'montant' => (float) $tarif->prix,
                    'montant_reduction' => 0,
                    'quantite' => 1,
                    'statut_paiement' => 'en_attente',
                    'methode_paiement' => 'especes',
                    'type_paiement' => 'especes',
                    'transaction_id' => null,
                    'utilise' => false,
                    'date_achat' => now(),
                    'reservation_expire_le' => now()->addHours(self::DUREE_RESERVATION_HEURES),
                ]);
            }
        }
    }

    /**
     * Active les billets réservés après paiement, sans en créer de nouveaux.
     * Les lots historiques créés avant la réservation immédiate sont générés
     * ici, avec la même validation de capacité.
     *
     * @param  Collection<int, LotPhysique>  $lots
     */
    public function confirmer(Collection $lots, string $transactionId): void
    {
        // Toutes les validations d'abord : une capacité insuffisante annule
        // l'ensemble de la confirmation via la transaction appelante.
        foreach ($lots as $lot) {
            $reserves = $this->reserves($lot);
            $expirees = $reserves->filter(fn (Ticket $t) => $t->reservation_expire_le?->isPast())->count();
            $aVerifier = max(0, (int) $lot->quantite - $reserves->count()) + $expirees;

            if ($aVerifier === 0) {
                continue;
            }

            $verrou = Evenement::whereKey($lot->evenement_id)->lockForUpdate()->firstOrFail();
            $tarif = Tarif::whereKey($lot->tarif_id)->lockForUpdate()->firstOrFail();
            $verrou->resetCachesCapacite();

            // Une réservation expirée a pu être vendue entre-temps : on revérifie
            // la jauge avant de récupérer la place.
            if (! $verrou->aPlacePour($tarif, $aVerifier)) {
                throw ValidationException::withMessages([
                    'quantites' => "Places insuffisantes pour « {$tarif->nom} ». Il ne reste que ".$verrou->placesRestantesPourTarif($tarif).' place(s).',
                ]);
            }

            if ($tarif->quantite_disponible !== null && ! $tarif->aStockPour($aVerifier)) {
                throw ValidationException::withMessages([
                    'quantites' => "Quantité restante insuffisante pour « {$tarif->nom} ».",
                ]);
            }
        }

        foreach ($lots as $lot) {
            $reserves = $this->reserves($lot)->sortBy('id')->values();
            $activated = 0;

            foreach ($reserves as $ticket) {
                if ($activated >= (int) $lot->quantite) {
                    $ticket->update([
                        'statut_paiement' => 'echoué',
                        'reservation_expire_le' => null,
                        'expire_at' => now(),
                    ]);
                    continue;
                }

                $this->activer($ticket, $transactionId);
                $activated++;
            }

            while ($activated < (int) $lot->quantite) {
                // Lots historiques sans réservation : génération directe.
                $this->activer(new Ticket([
                    'evenement_id' => $lot->evenement_id,
                    'tarif_id' => $lot->tarif_id,
                    'evenement_date_id' => $lot->tarif?->evenement_date_id,
                    'lot_physique_id' => $lot->id,
                    'source' => 'physique',
                    'compte_capacite' => true,
                    'nom_tarif' => $lot->tarif?->nom,
                    'montant' => (float) ($lot->tarif?->prix ?? 0),
                    'montant_reduction' => 0,
                    'quantite' => 1,
                    'utilise' => false,
                    'date_achat' => now(),
                ]), $transactionId);
                $activated++;
            }
        }
    }

    /**
     * Supprime les réservations d'un lot abandonné ou annulé : la place est
     * ainsi rendue immédiatement, sans attendre l'expiration des 24 h.
     *
     * @param  Collection<int, LotPhysique>  $lots
     */
    public function liberer(Collection $lots): void
    {
        $ids = $lots->pluck('id')->all();

        if ($ids === []) {
            return;
        }

        Ticket::whereIn('lot_physique_id', $ids)
            ->where('statut_paiement', 'en_attente')
            ->whereNotNull('reservation_expire_le')
            ->delete();
    }

    /** @return Collection<int, Ticket> */
    private function reserves(LotPhysique $lot): Collection
    {
        return Ticket::where('lot_physique_id', $lot->id)
            ->where('statut_paiement', 'en_attente')
            ->whereNotNull('reservation_expire_le')
            ->orderBy('id')
            ->get();
    }

    private function activer(Ticket $ticket, string $transactionId): void
    {
        $ticket->forceFill([
            'code_unique' => Ticket::genererCodeSecurise(),
            'qr_signature' => hash_hmac('sha256', Str::random(32), config('app.key') ?? 'fallback'),
            'statut_paiement' => 'payé',
            'reservation_expire_le' => null,
            'expire_at' => null,
            'methode_paiement' => 'especes',
            'type_paiement' => 'especes',
            'transaction_id' => 'PHYS-'.strtoupper(Str::random(8)),
            'fedapay_transaction_id' => $transactionId,
            'date_achat' => now(),
        ])->save();
    }
}
