<?php

namespace Tests\Feature;

use App\Mail\PaymentErrorAlert;
use App\Mail\PaymentMonitoringAlert;
use App\Services\PaymentMonitoringService;
use App\Models\Evenement;
use App\Models\Ticket;
use App\Models\User;
use App\Services\FedapayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

/**
 * Le mail « incident de paiement » ne part que si le débit est prouvé :
 * webhook FedaPay revérifié « approved » alors qu'aucun ticket ne peut être délivré.
 * Fermer la fenêtre de paiement (ou un refus, une attente) n'envoie rien.
 */
class MailIncidentPaiementTest extends TestCase
{
    use RefreshDatabase;

    private Ticket $ticket;

    private FedapayService&Mockery\MockInterface $fedapay;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Queue::fake();
        config(['services.fedapay.webhook_secret' => null]);

        $org = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
        $evenement = Evenement::create(['user_id' => $org->id, 'titre' => 'Abomey Vibes', 'date_event' => now()->addWeek(),
            'lieu' => 'Abomey', 'capacite' => 100, 'statut' => 'publié', 'gratuit' => false, 'commission_part_acheteur' => 4]);

        $this->ticket = Ticket::create([
            'evenement_id' => $evenement->id, 'code_unique' => 'RES-TEST01', 'qr_signature' => 'sig',
            'nom_acheteur' => 'Abel', 'email_acheteur' => 'abel@test.local', 'montant' => 5000, 'quantite' => 1,
            'statut_paiement' => 'en_attente', 'transaction_id' => 'GRP-TEST0001', 'date_achat' => now(),
        ]);

        $this->fedapay = Mockery::mock(FedapayService::class);
        $this->app->instance(FedapayService::class, $this->fedapay);
    }

    private function transaction(string $statut): array
    {
        return ['id' => 114698433, 'status' => $statut, 'amount' => 5200, 'mode' => 'mtn_open',
            'custom_metadata' => ['ticket_id' => (string) $this->ticket->id, 'group_transaction_id' => 'GRP-TEST0001']];
    }

    public function test_fermer_la_fenetre_de_paiement_n_envoie_aucun_mail(): void
    {
        $this->fedapay->shouldReceive('getTransaction')->with('114698433')->andReturn($this->transaction('canceled'));

        $this->get(route('paiement.callback', ['ticket' => $this->ticket->id, 'id' => '114698433']))->assertRedirect();

        Mail::assertNotSent(PaymentErrorAlert::class);
    }

    public function test_paiement_en_attente_sans_validation_n_envoie_aucun_mail(): void
    {
        $this->fedapay->shouldReceive('getTransaction')->with('114698433')->andReturn($this->transaction('pending'));

        $this->get(route('paiement.callback', ['ticket' => $this->ticket->id, 'id' => '114698433']))->assertRedirect();

        // La commande reste en attente : le webhook la confirmera si le paiement aboutit.
        $this->assertSame('en_attente', $this->ticket->fresh()->statut_paiement);
        Mail::assertNotSent(PaymentErrorAlert::class);
    }

    public function test_statut_fedapay_indisponible_n_envoie_aucun_mail(): void
    {
        $this->fedapay->shouldReceive('getTransaction')->andReturn(null);

        $this->get(route('paiement.callback', ['ticket' => $this->ticket->id, 'id' => '114698433']))->assertRedirect();

        Mail::assertNotSent(PaymentErrorAlert::class);
    }

    public function test_paiement_debite_mais_commande_plus_confirmable_previent_l_acheteur(): void
    {
        $this->ticket->update(['statut_paiement' => 'échoué']);
        $this->fedapay->shouldReceive('getTransaction')->andReturn($this->transaction('approved'));

        $this->postJson(route('paiement.webhook'), ['name' => 'transaction.approved', 'entity' => ['id' => 114698433, 'status' => 'approved']])
            ->assertOk();

        Mail::assertSent(PaymentErrorAlert::class, fn ($m) => $m->hasTo('abel@test.local'));
    }

    public function test_paiement_confirme_normalement_n_envoie_pas_le_mail_d_incident(): void
    {
        $this->fedapay->shouldReceive('getTransaction')->andReturn($this->transaction('approved'));

        $this->postJson(route('paiement.webhook'), ['name' => 'transaction.approved', 'entity' => ['id' => 114698433, 'status' => 'approved']])
            ->assertOk();

        $this->assertSame('payé', $this->ticket->fresh()->statut_paiement);
        Mail::assertNotSent(PaymentErrorAlert::class);
    }

    public function test_le_support_est_alerte_pour_chaque_acheteur_concerne(): void
    {
        config(['services.payment_monitoring.alert_email' => 'support@test.local']);
        $monitoring = app(PaymentMonitoringService::class);

        // Deux acheteurs différents à quelques secondes d'intervalle : deux alertes
        $monitoring->record('paiement_debite_sans_ticket', ['transaction_id' => '111'], null, null, 'erreur_paiement', 'critical', true);
        $monitoring->record('paiement_debite_sans_ticket', ['transaction_id' => '222'], null, null, 'erreur_paiement', 'critical', true);
        // Même transaction signalée deux fois (webhook en double) : pas de seconde alerte
        $monitoring->record('paiement_debite_sans_ticket', ['transaction_id' => '222'], null, null, 'erreur_paiement', 'critical', true);

        Mail::assertQueued(PaymentMonitoringAlert::class, 2);
    }
}
