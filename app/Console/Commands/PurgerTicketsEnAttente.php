<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\FedapayService;
use App\Services\PaiementMapper;
use App\Services\CommissionAcheteur;
use App\Services\ReconciliationService;
use App\Services\WaitlistPromotionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PurgerTicketsEnAttente extends Command
{
    protected $signature = 'tickets:purger-en-attente';

    protected $description = 'Libère les réservations en ligne expirées (achat public non payé) et supprime les tickets manuels en attente abandonnés, après vérification FedaPay';

    public function __construct(
        protected FedapayService $fedapay,
        protected ReconciliationService $reconciliation,
        protected WaitlistPromotionService $promotion,
    ) {
        parent::__construct();
    }

    public function handle()
    {
        $liberees = $this->purgerReservationsEnLigne();
        $supprimes = $this->purgerManuels();

        $this->info("{$liberees} réservation(s) en ligne expirée(s) libérée(s), {$supprimes} ticket(s) manuel(s) supprimé(s).");
    }

    /**
     * Libère les réservations en ligne (achat public) dont la durée de réservation est expirée,
     * puis relance la file d'attente pour proposer les places aux suivants.
     */
    protected function purgerReservationsEnLigne(): int
    {
        $reservations = Ticket::whereNotNull('reservation_expire_le')
            ->where('reservation_expire_le', '<', now())
            ->where('statut_paiement', 'en_attente')
            // Les réservations physiques ont leur propre cycle (confirmation FedaPay
            // ou commande annulée) : elles ne doivent pas être purgées ici comme
            // des achats publics, sinon les places seraient libérées à l'aveugle.
            ->whereNull('lot_physique_id')
            ->with('evenement', 'tarif')
            ->get();

        $liberees = 0;
        $confirmees = 0;
        $conserves = 0;
        // Chargement paresseux : on n'interroge FedaPay que si une réservation
        // expirée n'a aucun ID de transaction enregistré.
        $transactionsApprouvees = null;
        $rechercheFedaPayIndisponible = false;

        foreach ($reservations->groupBy('evenement_id') as $evenementId => $groupe) {
            $promotionNecessaire = false;

            foreach ($groupe->groupBy('transaction_id') as $groupeTickets) {
                $fedapayId = $groupeTickets->first()->fedapay_transaction_id;

                // Une transaction FedaPay existe : vérifier son statut réel avant toute décision
                if (filled($fedapayId)) {
                    $verification = $this->reconciliation->verifier($fedapayId);

                    if ($verification['ok'] && $verification['approuve']) {
                        // Paiement abouti mais jamais confirmé : auto-réparation.
                        // La place est DÉJÀ comptée dans quota_vendu par la réservation,
                        // donc on confirme sans re-compter (évite le double comptage).
                        $confirmes = 0;

                        DB::transaction(function () use ($groupeTickets, &$confirmes) {
                            foreach ($groupeTickets as $t) {
                                // Verrou + re-vérification : un webhook a pu confirmer
                                // ce billet entre la sélection et maintenant.
                                $locked = Ticket::whereKey($t->id)->lockForUpdate()->first();

                                if (! $locked
                                    || $locked->statut_paiement !== 'en_attente'
                                    || $locked->reservation_expire_le === null) {
                                    continue;
                                }

                                $locked->update([
                                    'statut_paiement' => 'payé',
                                    'reservation_expire_le' => null,
                                ]);

                                // La capacité est déjà comptée par la réservation ;
                                // le tarif, lui, ne l'est qu'à la confirmation.
                                $tarif = $locked->tarif()->lockForUpdate()->first();

                                if ($tarif) {
                                    $tarif->increment('quantite_vendue', max(1, (int) $locked->quantite));
                                }

                                $confirmes++;
                            }
                        });

                        $confirmees += $confirmes;
                        $conserves += $groupeTickets->count();
                        continue;
                    }

                    $abandonnee = $verification['ok']
                        && ($this->reconciliation->estStatutEchec($verification['statut'])
                            || $this->reconciliation->estPendingAbandonne($verification['statut'], $groupeTickets->first()->reservation_expire_le));

                    if ($abandonnee) {
                        $this->libererGroupe($groupeTickets);
                        $liberees += $groupeTickets->count();
                        $promotionNecessaire = true;
                        continue;
                    }

                    // Statut indéterminé ou pending encore dans la grâce : on garde pour le support
                    Log::warning('Purge réservation en ligne - statut indéterminé, conservé', [
                        'transaction_id' => $fedapayId,
                        'statut' => $verification['statut'] ?? null,
                    ]);
                    $conserves += $groupeTickets->count();
                    continue;
                }

                // Aucun ID enregistré (retour navigateur ET webhook perdus) :
                // interroger FedaPay AVANT de libérer. Un paiement approuvé ne
                // doit jamais être transformé en place libre.
                $transaction = $this->transactionApprouveePour(
                    $groupeTickets,
                    $transactionsApprouvees,
                    $rechercheFedaPayIndisponible
                );

                // Impossible de savoir si un paiement existe : ne jamais libérer
                // à l'aveugle. Le prochain passage (ou le rapprochement) tranchera.
                if ($rechercheFedaPayIndisponible) {
                    Log::warning('Purge réservation en ligne - recherche FedaPay indisponible, réservation conservée', [
                        'groupe' => $groupeTickets->first()->transaction_id,
                    ]);
                    $conserves += $groupeTickets->count();
                    continue;
                }

                if ($transaction !== null) {
                    $montantGroupe = $this->montantGroupeComplet($groupeTickets);
                    $montantTransaction = (float) ($transaction['amount'] ?? 0);

                    // Transaction trouvée mais montant incohérent : ne rien
                    // libérer et ne pas confirmer, laisser le support trancher.
                    if ($montantTransaction <= 0 || abs($montantGroupe - $montantTransaction) >= 1) {
                        Log::warning('Purge réservation en ligne - montant FedaPay incohérent, réservation conservée', [
                            'transaction_id' => (string) ($transaction['id'] ?? ''),
                            'groupe' => $groupeTickets->first()->transaction_id,
                            'montant_attendu' => $montantGroupe,
                            'montant_transaction' => $montantTransaction,
                        ]);
                        $conserves += $groupeTickets->count();
                        continue;
                    }

                    $confirmation = $this->confirmerGroupeApprouve($groupeTickets, $transaction);
                    $confirmees += $confirmation['confirmes'];
                    $conserves += $confirmation['conserves'];
                    continue;
                }

                // Vraiment aucun paiement chez FedaPay : libération légitime.
                $this->libererGroupe($groupeTickets);
                $liberees += $groupeTickets->count();
                $promotionNecessaire = true;
            }

            if ($promotionNecessaire) {
                $this->promotion->promouvoirEvenement((int) $evenementId);
            }
        }

        if ($liberees || $confirmees || $conserves) {
            Log::info("Purge réservations en ligne : {$liberees} libérées, {$confirmees} confirmées, {$conserves} conservées.");
        }

        return $liberees;
    }

    /**
     * Montant total de la commande : tous les billets du groupe, y compris
     * ceux déjà confirmés ou précédemment libérés.
     *
     * @param  \Illuminate\Support\Collection<int, Ticket>  $groupeTickets
     */
    protected function montantGroupeComplet($groupeTickets): float
    {
        $groupe = (string) $groupeTickets->first()->transaction_id;

        if (str_starts_with($groupe, 'GRP-')) {
            return CommissionAcheteur::totalCollection(Ticket::where('transaction_id', $groupe)->with('evenement')->get());
        }

        return CommissionAcheteur::totalCollection($groupeTickets);
    }

    /**
     * Cherche chez FedaPay un paiement approuvé correspondant au groupe, quand
     * aucun ID de transaction n'a été enregistré. La liste des transactions
     * approuvées est chargée une seule fois par exécution.
     *
     * @param  \Illuminate\Support\Collection<int, Ticket>  $groupeTickets
     * @param  array<int, array<string, mixed>>|null  $cache
     * @param  bool  $indisponible  positionné à vrai si FedaPay n'a pas pu être interrogé
     * @return array<string, mixed>|null
     */
    protected function transactionApprouveePour($groupeTickets, ?array &$cache, bool &$indisponible): ?array
    {
        if ($cache === null) {
            $cache = $this->fedapay->transactionsApprouvees(now()->subHours(48), 5);
            $indisponible = $this->fedapay->rechercheIndisponible();
        }

        if ($indisponible || $cache === []) {
            return null;
        }

        $references = [];

        foreach ($groupeTickets as $ticket) {
            $references[] = (string) $ticket->id;
            $references[] = (string) $ticket->transaction_id;
            $references[] = (string) $ticket->fedapay_transaction_id;
        }

        return $this->fedapay->transactionPourReferences($references, $cache);
    }

    /**
     * Confirme un groupe dont le paiement approuvé a été retrouvé chez FedaPay.
     * La place est déjà comptée (réservation) : confirmerTickets ne la recompte
     * pas et se contente de lever la réservation, d'écrire le log et d'envoyer
     * le billet.
     *
     * @param  \Illuminate\Support\Collection<int, Ticket>  $groupeTickets
     * @param  array<string, mixed>  $transaction
     * @return array{confirmes: int, conserves: int}
     */
    protected function confirmerGroupeApprouve($groupeTickets, array $transaction): array
    {
        $transactionId = (string) ($transaction['id'] ?? '');
        $mode = $transaction['mode'] ?? $transaction['payment_method'] ?? null;

        if (is_array($mode)) {
            $mode = $mode['provider'] ?? $mode['name'] ?? null;
        }

        $telephone = $transaction['phone'] ?? null;

        if (is_array($telephone)) {
            $telephone = $telephone['number'] ?? $telephone['phone_number'] ?? null;
        }

        Log::warning('Purge réservation en ligne - paiement approuvé retrouvé sans ID, confirmation', [
            'transaction_id' => $transactionId,
            'groupe' => $groupeTickets->first()->transaction_id,
            'montant' => (float) ($transaction['amount'] ?? 0),
        ]);

        $resultat = $this->reconciliation->confirmerTickets(
            $groupeTickets,
            $transactionId,
            PaiementMapper::operateur(is_string($mode) ? $mode : null),
            is_string($telephone) ? $telephone : null,
        );

        return [
            'confirmes' => (int) ($resultat['confirmes'] ?? 0),
            'conserves' => $groupeTickets->count(),
        ];
    }

    /**
     * Libère atomiquement la place d'un ticket en_attente expiré : décrémente le quota
     * (la place avait été réservée à l'achat) et marque le ticket comme échoué.
     */
    protected function libererGroupe($groupeTickets): void
    {
        DB::transaction(function () use ($groupeTickets) {
            foreach ($groupeTickets as $ticket) {
                // Verrouille et re-vérifie pour éviter de libérer deux fois une même place
                $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->first();
                if (! $locked || $locked->statut_paiement !== 'en_attente' || ! $locked->reservation_expire_le) {
                    continue;
                }

                $evenement = $locked->evenement()->lockForUpdate()->first();
                if ($evenement) {
                    $evenement->decrement('quota_vendu', max(1, (int) $locked->quantite));
                }

                $locked->update([
                    'statut_paiement' => 'échoué',
                    'reservation_expire_le' => null,
                ]);
            }
        });
    }

    /**
     * Logique existante : purge des tickets manuels abandonnés (source vente_manuelle).
     */
    protected function purgerManuels(): int
    {
        $candidats = Ticket::where('source', 'vente_manuelle')
            ->where('statut_paiement', 'en_attente')
            ->where('date_achat', '<', now()->subHours(2))
            ->with('evenement', 'tarif')
            ->get();

        $groupes = $candidats->groupBy('transaction_id');

        $supprimes = 0;
        $confirmees = 0;
        $conserves = 0;

        foreach ($groupes as $groupe) {
            $transactionId = $groupe->first()->fedapay_transaction_id;

            if (! $transactionId) {
                $supprimes += $this->supprimerGroupe($groupe);
                continue;
            }

            $verification = $this->reconciliation->verifier($transactionId);

            if ($verification['ok'] && $verification['approuve']) {
                $resultat = $this->reconciliation->confirmerTickets(
                    $groupe,
                    $transactionId,
                    null,
                    null,
                    false
                );
                $confirmees += $resultat['confirmes'] ?? 0;
                $conserves += $groupe->count();
            } elseif ($verification['ok'] && in_array(
                $verification['statut'],
                ['declined', 'canceled', 'cancelled', 'cancel'],
                true
            )) {
                $supprimes += $this->supprimerGroupe($groupe);
            } else {
                Log::warning('Purge en_attente - statut indéterminé, tickets conservés', [
                    'transaction_id' => $transactionId,
                    'statut' => $verification['statut'] ?? null,
                ]);
                $conserves += $groupe->count();
            }
        }

        Log::info("Purge manuels : {$supprimes} supprimés, {$confirmees} confirmés, {$conserves} conservés.");

        return $supprimes;
    }

    protected function supprimerGroupe($groupe): int
    {
        foreach ($groupe as $ticket) {
            try {
                $ticket->delete();
            } catch (\Exception $e) {
                Log::error('Purge en_attente - échec suppression ticket ' . $ticket->id . ' : ' . $e->getMessage());
            }
        }
        return $groupe->count();
    }
}
