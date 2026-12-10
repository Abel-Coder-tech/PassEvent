<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RetraitDemandeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_la_confirmation_du_retrait_envoie_un_mail_a_l_organisateur(): void
    {
        $organisateur = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
        $superadmin = User::factory()->create(['role' => 'super_admin', 'statut' => 'actif']);

        $retrait = Withdrawal::create([
            'user_id' => $organisateur->id,
            'montant' => 1000,
            'commission_percentage' => 5,
            'nom' => $organisateur->nom,
            'mobile' => '0197000000',
            'reseau' => 'mtn',
            'status' => 'en_cours',
        ]);

        $this->actingAs($superadmin, 'superadmin')
            ->post(route('superadmin.retraits.confirmer', $retrait))
            ->assertRedirect();

        $this->assertSame('payé', $retrait->fresh()->status);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RetraitConfirmed::class, function ($mail) use ($organisateur) {
            return $mail->hasTo($organisateur->email);
        });
    }

    public function test_le_bouton_envoyer_enregistre_la_demande_de_retrait(): void
    {
        $organisateur = User::factory()->create([
            'role' => 'admin',
            'statut' => 'actif',
            'mot_de_passe' => bcrypt('bon-mot-de-passe'),
        ]);

        $evenement = Evenement::create([
            'user_id' => $organisateur->id,
            'titre' => 'Brunch des apoutchou',
            'slug' => 'brunch-apoutchou-'.uniqid(),
            'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou',
            'capacite' => 100,
            'statut' => 'publié',
            'gratuit' => false,
        ]);

        DB::table('ticket')->insert([
            'evenement_id' => $evenement->id,
            'code_unique' => 'PAX-'.strtoupper(uniqid()),
            'qr_signature' => 'signature-test',
            'nom_tarif' => 'Standard',
            'montant' => 2000,
            'montant_reduction' => 0,
            'quantite' => 1,
            'statut_paiement' => 'payé',
            'methode_paiement' => 'mtn',
            'type_paiement' => 'mobile_money',
            'utilise' => false,
            'date_achat' => now(),
            'source' => 'en_ligne',
            'created_at' => now(),
        ]);

        $numero = $organisateur->numerosRetrait()->create([
            'operateur' => 'mtn',
            'nom' => 'Awa Kone',
            'mobile' => '0197000000',
        ]);

        $this->assertGreaterThanOrEqual(1000, $organisateur->fresh()->soldeRetrait()['soldeDisponible']);

        $this->actingAs($organisateur)
            ->postJson(route('admin.retraits.store'), [
                'reseau' => 'mtn',
                'numero_id' => $numero->id,
                'montant' => 1000,
                'password' => 'bon-mot-de-passe',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(1, Withdrawal::where('user_id', $organisateur->id)->count());
        $this->assertDatabaseHas('withdrawals', [
            'user_id' => $organisateur->id,
            'montant' => 1000,
            'status' => 'en_attente',
            'mobile' => '0197000000',
        ]);
    }
}
