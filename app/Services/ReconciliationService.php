<?php

namespace App\Services;

use App\Mail\TicketEmail;
use App\Models\DemandeRemboursement;
use App\Models\Evenement;
use App\Models\Log as LogModel;
use App\Models\Tarif;
use App\Models\Ticket;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ReconciliationService
{
    /**
     * Statuts FedaPay considérés comme un paiement définitivement non abouti.
     */
    public const STATUTS_ECHEC = ['declined', 'canceled', 'cancelled', 'cancel', 'expired'];

    /**
     * Délai de grâce après expiration d'une réservation : zéro. Dès que la réservation
     * (15 min) expire, un paiement resté "pending" est considéré comme abandonné :
     * aucun tiers ne peut reprendre une transaction FedaPay en cours.
     */
    public const GRACE_PENDING_MINUTES = 0;

    protected FedapayService $fedapay;

    public function __construct(FedapayService $fedapay)
    {
        $this->fedapay = $fedapay;
    }

    /**
     * Un statut FedaPay correspond-il à un paiement définitivement non abouti ?
     */
    public function estStatutEchec(?string $statut): bool
    {
        return in_array($statut, self::STATUTS_ECHEC, true);
    }

    /**
     * Un paiement resté "pending" avec une réservation déjà expirée est abandonné
     * (aucun délai de grâce : la réservation de 15 min écoulée suffit).
     */
    public function estPendingAbandonne(?string $statut, ?Carbon $reservationExpireLe): bool
    {
        return $statut === 'pending'
            && $reservationExpireLe !== null
            && $reservationExpireLe->lt(now()->subMinutes(self::GRACE_PENDING_MINUTES));
    }

    /**
     * Libère les places d'un groupe de tickets en attente : restaure le quota
     * (déjà compté à la réservation) et marque les tickets comme échoués.
     */
    public function libererGroupe(Collection $tickets, ?string $motif = null): array
    {
        DB::beginTransaction();
        try {
            $liberes = 0;
            $ignores = 0;

            foreach ($tickets as $ticket) {
                $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->first();
                if (! $locked || $locked->statut_paiement !== 'en_attente') {
                    $ignores++;
                    continue;
                }

                $evenement = $locked->evenement()->lockForUpdate()->first();

                // Seule une réservation comptée à la création doit rendre sa place.
                // Un ticket manuel en attente n'a jamais consommé de quota.
                if ($evenement && $locked->reservation_expire_le !== null) {
                    $nouveauQuota = max(0, (int) $evenement->quota_vendu - max(1, (int) $locked->quantite));
                    $evenement->update(['quota_vendu' => $nouveauQuota]);
                }

                // Paiement non abouti : suite normale d'un achat, pas une réconciliation.
                $this->log('liberation_ticket', $locked, ['motif' => $motif, 'par' => $this->acteur()], 'achat');

                $locked->update([
                    'statut_paiement' => 'échoué',
                    'reservation_expire_le' => null,
                ]);
                $liberes++;
            }

            DB::commit();

            return [
                'success' => true,
                'liberes' => $liberes,
                'message' => "{$liberes} ticket(s) marqué(s) échoué(s) et place(s) libérée(s)" . ($ignores ? ", {$ignores} ignoré(s)" : '') . '.',
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Reconciliation - libération tickets : ' . $e->getMessage());

            return ['success' => false, 'message' => 'Une erreur est survenue lors de la libération des places.'];
        }
    }

    /**
     * Vérifie une transaction FedaPay via l'API (ne fait jamais confiance aux saisies client).
     */
    public function verifier(string $transactionId): array
    {
        $data = $this->fedapay->getTransaction($transactionId);

        if (!$data) {
            return ['ok' => false, 'message' => 'Transaction introuvable ou API FedaPay injoignable.'];
        }

        $statut = $data['status'] ?? null;

        return [
            'ok' => true,
            'approuve' => in_array($statut, ['approved', 'completed', 'accepted'], true),
            'statut' => $statut,
            'montant' => $data['amount'] ?? null,
            'devise' => $data['currency'] ?? null,
            'telephone' => $data['phone'] ?? null,
            'date' => $data['created_at'] ?? null,
            'customer' => $data['customer'] ?? null,
            'raw' => $data,
        ];
    }

    /**
     * Recherche des tickets (en attente ou payés) par transaction, email, téléphone ou code.
     */
    public function trouverTickets(?string $transactionId = null, ?string $email = null, ?string $telephone = null, ?string $code = null, ?int $evenementId = null): Collection
    {
        $query = Ticket::with('evenement', 'tarif');

        if ($transactionId) {
            $query->where(function ($q) use ($transactionId) {
                $q->where('transaction_id', $transactionId)
                    ->orWhere('fedapay_transaction_id', $transactionId);
            });
        }

        if ($email) {
            $query->where('email_acheteur', $email);
        }

        if ($telephone) {
            $query->where(function ($q) use ($telephone) {
                $q->where('telephone_acheteur', $telephone)
                    ->orWhere('telephone_paiement', $telephone);
            });
        }

        if ($code) {
            $query->where('code_unique', 'like', '%' . $code . '%');
        }

        if ($evenementId) {
            $query->where('evenement_id', $evenementId);
        }

        return $query->orderByDesc('date_achat')->limit(100)->get();
    }

    /**
     * Confirme des tickets en attente (paiement vérifié ou forcé) :
     * passage à payé, quotas, log d'audit et envoi de l'email.
     */
    public function confirmerTickets(Collection $tickets, ?string $transactionId, ?string $methodePaiement = null, ?string $telephonePaiement = null, bool $force = false): array
    {
        if ($tickets->isEmpty()) {
            return ['success' => false, 'message' => 'Aucun ticket sélectionné.'];
        }

        $confirmes = 0;
        $dejaPayes = 0;
        $ignores = 0;
        $sansPlace = 0;
        $ticketsConfirmes = [];

        DB::beginTransaction();
        try {
            foreach ($tickets as $ticket) {
                // Verrou pessimiste : évite qu'une confirmation concurrente
                // (webhook, purge) compte deux fois la place et le tarif.
                $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->first();

                if (! $locked) {
                    continue;
                }

                $ticket = $locked;

                if ($ticket->statut_paiement === 'payé') {
                    $dejaPayes++;
                    continue;
                }

                // Un billet annulé ou expiré ne redevient jamais payé.
                if ($ticket->annule || $ticket->expire_at !== null) {
                    $ignores++;
                    continue;
                }

                $statutAvant = $ticket->statut_paiement;
                // Une place déjà réservée à la création (vente mobile en attente)
                // ne doit pas être comptée deux fois à la confirmation.
                $reservationDejaComptee = $ticket->reservation_expire_le !== null;

                // Sinon la place n'est pas (ou plus) tenue : vérifier qu'il en
                // reste avant de confirmer, sous verrou de l'événement.
                if (! $reservationDejaComptee) {
                    $evenementVerrouille = Evenement::whereKey($ticket->evenement_id)->lockForUpdate()->first();
                    $tarifVerrouille = $ticket->tarif_id ? Tarif::whereKey($ticket->tarif_id)->lockForUpdate()->first() : null;
                    $quantite = max(1, (int) $ticket->quantite);
                    // Multijours : un billet en attente sans expiration est déjà compté dans l'occupation.
                    $dejaCompte = $evenementVerrouille && $evenementVerrouille->estMultiJour()
                        && Ticket::whereKey($ticket->id)->actifsPourCapacite()->exists()
                        ? $quantite : 0;

                    if (! $evenementVerrouille || ! $evenementVerrouille->aPlacePour($tarifVerrouille, $quantite, $dejaCompte)) {
                        $this->log('confirmation_refusee_complet', $ticket, ['par' => $this->acteur(), 'transaction_id' => $transactionId]);
                        $sansPlace++;
                        continue;
                    }
                }

                $ticket->update([
                    'statut_paiement' => 'payé',
                    'transaction_id' => $transactionId ?? $ticket->transaction_id,
                    'fedapay_transaction_id' => $transactionId ?? $ticket->fedapay_transaction_id,
                    'methode_paiement' => $methodePaiement ?? $ticket->methode_paiement ?? 'mobile_money',
                    'type_paiement' => PaiementMapper::moyenPaiement($methodePaiement ?? $ticket->methode_paiement ?? 'mobile_money'),
                    'telephone_paiement' => $telephonePaiement ?? $ticket->telephone_paiement,
                    'reservation_expire_le' => null,
                ]);

                $ticket->load('evenement', 'tarif');

                if (! $reservationDejaComptee) {
                    $ticket->evenement->increment('quota_vendu', $ticket->quantite);
                }

                if ($ticket->tarif) {
                    $ticket->tarif->increment('quantite_vendue', $ticket->quantite);
                }

                $this->log('confirmation_ticket', $ticket, [
                    'transaction_id' => $transactionId,
                    'force' => $force,
                    'par' => $this->acteur(),
                    'amount' => (float) $ticket->montant,
                    'currency' => 'XOF',
                    'quantity' => (int) $ticket->quantite,
                    'source' => $ticket->source,
                    'status_before' => $statutAvant,
                    'status_after' => 'payé',
                    'payment_method' => $methodePaiement ?? $ticket->methode_paiement,
                ]);

                $ticketsConfirmes[] = $ticket;
                $confirmes++;
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('ReconciliationService::confirmerTickets - ' . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la confirmation des tickets.'];
        }

        $this->envoyerEmails(collect($ticketsConfirmes));

        return [
            'success' => true,
            'message' => "{$confirmes} ticket(s) confirmé(s)" . ($dejaPayes ? ", {$dejaPayes} déjà payé(s)" : '')
                . ($ignores ? ", {$ignores} annulé(s)/expiré(s) ignoré(s)" : '')
                . ($sansPlace ? ", {$sansPlace} non confirmé(s) faute de place" : '') . '.',
            'confirmes' => $confirmes,
            'deja_payes' => $dejaPayes,
            'ignores' => $ignores,
            'sans_place' => $sansPlace,
        ];
    }

    /**
     * Envoie l'email des billets confirmés et trace l'envoi.
     *
     * Le marquage de email_envoye_at évite que le rattrapage
     * `tickets:envoyer-emails` ne renvoie une deuxième copie du billet.
     * Un échec est comptabilisé pour que le rattrapage réessaie (5 max).
     *
     * @param  Collection<int, Ticket>  $tickets
     */
    protected function envoyerEmails(Collection $tickets): void
    {
        foreach ($tickets as $ticket) {
            if (!$ticket->email_acheteur || !$ticket->estDelivrable()) {
                continue;
            }

            $this->envoyerEmail($ticket);
        }
    }

    /**
     * Envoie le billet et trace le résultat.
     *
     * @return bool Vrai si le serveur SMTP a accepté le message.
     */
    protected function envoyerEmail(Ticket $ticket): bool
    {
        try {
            Mail::to($ticket->email_acheteur)->send(new TicketEmail(collect([$ticket])));

            Ticket::whereKey($ticket->id)->update([
                'email_envoye_at' => now(),
                'email_derniere_erreur' => null,
            ]);

            return true;
        } catch (\Throwable $e) {
            Ticket::whereKey($ticket->id)
                ->whereNull('email_envoye_at')
                ->increment('email_tentatives', 1, [
                    'email_derniere_erreur' => mb_substr($e->getMessage(), 0, 500),
                ]);

            Log::error('Reconciliation - email ticket non envoyé à ' . $ticket->email_acheteur . ' : ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Recrée un ticket purgé ou manquant (source reconciliation) avec quota, log et email.
     */
    public function recreerTicket(array $data): array
    {
        $evenement = Evenement::find($data['evenement_id']);
        if (!$evenement) {
            return ['success' => false, 'message' => 'Événement introuvable.'];
        }

        $tarif = $evenement->tarifs()->where('statut', 'actif')->where('id', $data['tarif_id'] ?? 0)->first()
            ?? $evenement->tarifs()->where('statut', 'actif')->first();

        $nomTarif = $tarif?->nom ?? 'Standard';
        $montant = (float) ($data['montant'] ?? ($tarif?->prix ?? 0));
        $quantite = max(1, (int) ($data['quantite'] ?? 1));

        DB::beginTransaction();
        try {
            $tickets = collect();
            for ($i = 0; $i < $quantite; $i++) {
                $ticket = Ticket::create([
                    'evenement_id' => $evenement->id,
                    'tarif_id' => $tarif?->id,
                    'source' => 'reconciliation',
                    'code_unique' => Ticket::genererCodeSecurise(),
                    'qr_signature' => hash_hmac('sha256', Str::random(32), config('app.key') ?? 'fallback'),
                    'nom_acheteur' => $data['nom_acheteur'] ?? 'Client',
                    'telephone_acheteur' => $data['telephone'] ?? null,
                    'email_acheteur' => $data['email'] ?? null,
                    'nom_tarif' => $nomTarif,
                    'montant' => $montant,
                    'quantite' => 1,
                    'statut_paiement' => 'payé',
                    'methode_paiement' => $data['methode_paiement'] ?? 'mobile_money',
                    'type_paiement' => PaiementMapper::moyenPaiement($data['methode_paiement'] ?? 'mobile_money'),
                    'transaction_id' => $data['transaction_id'] ?? ('RECON-' . strtoupper(Str::random(8))),
                    'fedapay_transaction_id' => $data['fedapay_transaction_id'] ?? null,
                    'utilise' => false,
                    'date_achat' => $data['date_achat'] ?? now(),
                ]);
                $tickets->push($ticket);
            }

            $evenement->increment('quota_vendu', $quantite);
            if ($tarif) {
                $tarif->increment('quantite_vendue', $quantite);
            }

            foreach ($tickets as $ticket) {
                $this->log('recreation_ticket', $ticket, [
                    'transaction_id' => $data['transaction_id'] ?? null,
                    'par' => $this->acteur(),
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('ReconciliationService::recreerTicket - ' . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la recréation du ticket.'];
        }

        $this->envoyerEmails($tickets);

        return [
            'success' => true,
            'message' => "{$quantite} ticket(s) recréé(s) et envoyé(s).",
            'tickets' => $tickets,
        ];
    }

    /**
     * Supprime des tickets en attente (paiement non abouti). Ne touche jamais aux tickets payés.
     */
    public function supprimerGroupe(Collection $tickets, ?string $motif = null): array
    {
        $supprimes = 0;
        $ignores = 0;

        foreach ($tickets as $ticket) {
            if ($ticket->statut_paiement === 'payé') {
                $ignores++;
                continue;
            }
            $this->log('suppression_ticket', $ticket, ['motif' => $motif, 'par' => $this->acteur()]);
            $ticket->delete();
            $supprimes++;
        }

        return [
            'success' => true,
            'message' => "{$supprimes} ticket(s) supprimé(s)" . ($ignores ? ", {$ignores} payé(s) conservé(s)" : '') . '.',
        ];
    }

    /**
     * Renvoie l'email du ticket à l'acheteur.
     */
    public function renvoyerEmail(Ticket $ticket): array
    {
        $ticket->load('evenement', 'tarif');

        if (! $ticket->estDelivrable()) {
            $this->log('renvoi_email_refuse', $ticket, ['par' => $this->acteur(), 'statut' => $ticket->statut_paiement]);

            return ['success' => false, 'message' => 'Ce billet ne peut pas être envoyé : son paiement n\'est pas confirmé.'];
        }

        if (! $ticket->email_acheteur) {
            return ['success' => false, 'message' => 'Aucune adresse email n\'est renseignée pour ce billet.'];
        }

        if (! $this->envoyerEmail($ticket)) {
            return ['success' => false, 'message' => "Erreur lors de l'envoi de l'email."];
        }

        $this->log('renvoi_email', $ticket, ['par' => $this->acteur()]);

        return ['success' => true, 'message' => 'Email renvoyé au client.'];
    }

    /**
     * Remboursement direct superadmin (sans passer par l'organisateur).
     * Crée une demande déjà traitée, marque les tickets remboursés et avertit le client.
     */
    public function rembourser(Collection $tickets, string $motif, ?string $notes = null): array
    {
        if ($tickets->isEmpty()) {
            return ['success' => false, 'message' => 'Aucun ticket sélectionné.'];
        }

        $montantTotal = $tickets->sum('montant');

        DB::beginTransaction();
        try {
            $demande = DemandeRemboursement::create([
                'organisateur_id' => null,
                'evenement_id' => $tickets->first()->evenement_id,
                'origine' => 'support_superadmin',
                'type' => $tickets->count() > 1 ? 'groupe' : 'individuel',
                'montant_total' => $montantTotal,
                'motif' => $motif,
                'notes_admin' => $notes,
                'statut' => 'rembourse',
                'traitee_par' => auth('superadmin')->id(),
                'traitee_le' => now(),
            ]);

            $demande->tickets()->attach($tickets->pluck('id'));

            foreach ($tickets as $ticket) {
                if ($ticket->statut_paiement !== 'remboursé') {
                    $ticket->update(['statut_paiement' => 'remboursé']);
                }
                $this->log('remboursement_direct', $ticket, [
                    'demande_id' => $demande->id,
                    'montant' => $ticket->montant,
                    'par' => $this->acteur(),
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('ReconciliationService::rembourser - ' . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors du remboursement.'];
        }

        foreach ($tickets as $ticket) {
            $ticket->load('evenement');
            if (!$ticket->email_acheteur) {
                continue;
            }
            try {
                Mail::send('emails.message-paxevent', ['texte' => 
                    "Votre paiement de " . number_format($ticket->montant, 0, ',', ' ') . " F pour \"{$ticket->evenement->titre}\" a été remboursé.\n\n" .
                    "Motif : {$motif}\n\n" .
                    "Si vous avez des questions, contactez le support PaxEvent."],
                    function ($m) use ($ticket) {
                        $m->to($ticket->email_acheteur)
                            ->subject("Remboursement effectué : {$ticket->evenement->titre} — PaxEvent");
                    }
                );
            } catch (\Exception $e) {
                Log::error('Reconciliation - email remboursement non envoyé à ' . $ticket->email_acheteur);
            }
        }

        return [
            'success' => true,
            'message' => "Remboursement direct de " . number_format($montantTotal, 0, ',', ' ') . " F enregistré (" . $tickets->count() . " ticket(s)).",
        ];
    }

    /**
     * Journalise chaque action de support pour audit.
     */
    protected function log(string $action, Ticket $ticket, array $details = [], string $type = 'reconciliation'): void
    {
        LogModel::create([
            'ticket_id' => $ticket->id,
            'type_operation' => $type,
            'details' => array_merge(['action' => $action], $details),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    protected function acteur(): string
    {
        return auth('superadmin')->user()?->email ?? 'superadmin';
    }
}
