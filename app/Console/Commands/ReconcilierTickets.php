<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\PaiementMapper;
use App\Services\PaymentMonitoringService;
use App\Services\ReconciliationService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ReconcilierTickets extends Command
{
    protected $signature = 'tickets:reconcilier';

    protected $description = 'Vérifie via l\'API FedaPay les tickets en attente avec transaction et répare automatiquement les paiements aboutis';

    public function __construct(
        protected ReconciliationService $reconciliation,
        protected PaymentMonitoringService $paymentMonitoring,
    ) {
        parent::__construct();
    }

    public function handle()
    {
        $candidats = Ticket::where('statut_paiement', 'en_attente')
            ->whereNotNull('fedapay_transaction_id')
            ->with('evenement', 'tarif')
            ->get();

        // Regroupe par transaction FedaPay : une décision par paiement
        $groupes = $candidats->groupBy('fedapay_transaction_id');

        $confirmees = 0;
        $supprimes = 0;
        $conserves = 0;

        foreach ($groupes as $txId => $groupe) {
            $verification = $this->reconciliation->verifier($txId);

            if ($verification['ok'] && $verification['approuve']) {
                // Paiement abouti : confirmation automatique (auto-réparation)
                $raw = $verification['raw'] ?? [];
                $mode = $raw['mode'] ?? $raw['payment_method'] ?? null;
                $mode = is_array($mode) ? ($mode['provider'] ?? $mode['name'] ?? null) : $mode;
                $res = $this->reconciliation->confirmerTickets($groupe, $txId, PaiementMapper::operateur($mode), null, false);
                $confirmees += $res['confirmes'] ?? 0;

                if (($res['ignores'] ?? 0) > 0) {
                    $this->signalerDebitSansBillet((string) $txId, $groupe, (float) ($raw['amount'] ?? 0));
                }
            } elseif ($verification['ok'] && ($this->reconciliation->estStatutEchec($verification['statut'])
                    || $this->reconciliation->estPendingAbandonne($verification['statut'], $groupe->first()->reservation_expire_le))) {
                // Paiement définitivement non abouti / abandonné : pour une réservation en ligne,
                // on libère la place (le quota a été pré-compté) ; pour une vente manuelle, on supprime
                // (le quota n'est compté qu'à la confirmation).
                if ($groupe->first()->source === 'vente_manuelle') {
                    $this->reconciliation->supprimerGroupe($groupe, 'Paiement non abouti (réconciliation automatique)');
                } else {
                    $this->reconciliation->libererGroupe($groupe, 'Paiement non abouti (réconciliation automatique)');
                }
                $supprimes += $groupe->count();
            } elseif ($verification['ok'] && $verification['statut'] === 'pending'
                && $groupe->first()->reservation_expire_le?->isFuture()) {
                // Paiement en cours ou fenêtre fermée, réservation encore valable :
                // situation normale, rien à signaler au support.
                $conserves += $groupe->count();
            } elseif ($groupe->every(fn (Ticket $ticket) => $ticket->annule || $ticket->expire_at !== null)) {
                // Vente annulée par l'agent ou expirée, sans paiement connu : rien à
                // signaler. Elle reste vérifiée à chaque passage, au cas où un
                // paiement serait finalement approuvé.
                $conserves += $groupe->count();
            } else {
                // Statut indéterminé : conservé pour le support
                $this->paymentMonitoring->record(
                    'reconciliation_indeterminee',
                    [
                        'transaction_id' => (string) $txId,
                        'verified_status' => $verification['statut'] ?? null,
                        'ticket_count' => $groupe->count(),
                        'api_ok' => (bool) $verification['ok'],
                        'source' => 'scheduled_reconciliation',
                    ],
                    null,
                    $groupe->first()?->id,
                    'reconciliation',
                    $verification['ok'] ? 'warning' : 'critical',
                    ! $verification['ok'],
                );

                Log::warning('Réconciliation automatique - statut indéterminé, tickets conservés', [
                    'transaction_id' => $txId,
                    'statut' => $verification['statut'] ?? null,
                ]);
                $conserves += $groupe->count();
            }
        }

        $this->info("{$confirmees} ticket(s) confirmé(s), {$supprimes} supprimé(s), {$conserves} conservé(s) (indéterminé).");
    }

    /**
     * Paiement approuvé alors que la vente a été annulée ou a expiré : l'acheteur
     * est débité sans billet. Une seule alerte par transaction.
     *
     * @param  Collection<int, Ticket>  $groupe
     */
    protected function signalerDebitSansBillet(string $transactionId, Collection $groupe, float $montant): void
    {
        if (! Cache::add('reconciliation:debit-sans-billet:'.$transactionId, true, now()->addDays(30))) {
            return;
        }

        $this->paymentMonitoring->record(
            'paiement_debite_sans_ticket',
            [
                'a_faire' => 'Débit confirmé par FedaPay sur une vente annulée ou expirée : délivrer le billet à l\'acheteur ou le rembourser.',
                'transaction_id' => $transactionId,
                'ticket_id' => $groupe->first()->id,
                'amount' => $montant,
                'currency' => 'XOF',
                'source' => 'scheduled_reconciliation',
            ],
            null,
            $groupe->first()->id,
            'erreur_paiement',
            'critical',
            true,
        );
    }
}
