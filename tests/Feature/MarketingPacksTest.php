<?php

namespace Tests\Feature;

use App\Models\MarketingAchat;
use App\Models\MarketingUtilisation;
use App\Models\User;
use App\Services\FedapayService;
use App\Services\MarketingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * Packs marketing achetés depuis le tableau de bord, crédits et suivi.
 */
class MarketingPacksTest extends TestCase
{
    use RefreshDatabase;

    private function organisateur(): User
    {
        return User::create([
            'nom' => 'Org marketing',
            'email' => uniqid('mkt-').'@paxevent.test',
            'mot_de_passe' => bcrypt('secret'),
            'role' => 'admin',
            'statut' => 'actif',
        ]);
    }

    public function test_la_page_propose_les_packs_et_les_prix(): void
    {
        $user = $this->organisateur();

        $this->actingAs($user)->get(route('admin.marketing.index'))
            ->assertOk()
            ->assertSee('Pack Démarrage')
            ->assertSee('Pack Croissance')
            ->assertSee('Pack Événement Majeur')
            ->assertSee('10 000 F')
            ->assertSee('36 000 F')
            ->assertSee('150 000 F')
            ->assertSee('5 000 F');
    }

    public function test_acheter_un_pack_sms_cree_une_commande_en_attente(): void
    {
        $user = $this->organisateur();

        $this->actingAs($user)->post(route('admin.marketing.commander'), [
            'type' => 'sms',
            'pack' => 'croissance',
        ])->assertRedirect();

        $achat = MarketingAchat::firstOrFail();
        $this->assertSame('sms', $achat->type);
        $this->assertSame(2000, (int) $achat->quantite);
        $this->assertSame(36000.0, (float) $achat->montant);
        $this->assertSame(MarketingAchat::STATUT_ATTENTE, $achat->statut);
        $this->assertSame(0, MarketingService::solde($user->id, 'sms')['restants']);
    }

    public function test_le_callback_confirme_le_paiement_et_credite_le_solde(): void
    {
        $user = $this->organisateur();
        $this->actingAs($user)->post(route('admin.marketing.commander'), [
            'type' => 'sms',
            'pack' => 'demarrage',
        ]);
        $achat = MarketingAchat::firstOrFail();

        $fedapay = Mockery::mock(FedapayService::class);
        $fedapay->shouldReceive('getTransaction')->andReturn([
            'id' => 'tx123',
            'status' => 'approved',
            'amount' => 10000,
            'custom_metadata' => ['type' => 'marketing', 'reference' => $achat->reference_paiement],
        ]);
        $this->app->instance(FedapayService::class, $fedapay);

        $this->get(route('marketing.callback', [
            'reference' => $achat->reference_paiement,
            'id' => 'tx123',
            'status' => 'approved',
        ]))->assertRedirect(route('admin.marketing.index'));

        $this->assertSame(MarketingAchat::STATUT_PAYE, $achat->fresh()->statut);
        $this->assertSame(500, MarketingService::solde($user->id, 'sms')['restants']);

        MarketingService::consommer($user->id, 'sms', 120);
        $this->assertSame(380, MarketingService::solde($user->id, 'sms')['restants']);
    }

    public function test_le_forfait_email_donne_droits_a_deux_mille_emails(): void
    {
        $user = $this->organisateur();

        $this->actingAs($user)->post(route('admin.marketing.commander'), [
            'type' => 'email',
            'pack' => 'email2000',
        ])->assertRedirect();

        $achat = MarketingAchat::firstOrFail();
        $this->assertSame(2000, (int) $achat->quantite);
        $this->assertSame(5000.0, (float) $achat->montant);
        $this->assertSame(0, (int) MarketingUtilisation::count());
    }
}
