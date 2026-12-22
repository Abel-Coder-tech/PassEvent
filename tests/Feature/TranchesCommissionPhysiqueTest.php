<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\LotPhysique;
use App\Models\Tarif;
use App\Models\User;
use App\Services\CommissionPhysique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Taux fixe : 3 % par billet physique généré, quelle que soit la quantité
 * (plus de tranche à 2 % au-delà de 500 billets).
 */
class TranchesCommissionPhysiqueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_le_service_decoupe_les_tranches(): void
    {
        $calcul = CommissionPhysique::pourLot(400, 150, 1000);

        $this->assertSame(4500.0, $calcul['montant']); // 150 × 30 F
        $this->assertSame(3.0, $calcul['taux_effectif']);
        $this->assertSame([
            ['quantite' => 150, 'taux' => 3.0, 'montant' => 4500.0],
        ], $calcul['tranches']);

        $this->assertSame(3.0, CommissionPhysique::tauxPourRang(500));
        $this->assertSame(3.0, CommissionPhysique::tauxPourRang(5000));
    }

    public function test_400_puis_150_tout_est_facture_a_trois_pourcent(): void
    {
        $user = User::create([
            'nom' => 'Org tranches',
            'email' => uniqid('tr-').'@paxevent.test',
            'mot_de_passe' => bcrypt('secret'),
            'role' => 'admin',
            'statut' => 'actif',
        ]);
        $evenement = Evenement::create([
            'user_id' => $user->id,
            'titre' => 'Grand événement',
            'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou',
            'capacite' => 600,
            'statut' => 'publié',
            'gratuit' => false,
        ]);
        $tarif = Tarif::create([
            'evenement_id' => $evenement->id,
            'nom' => 'Standard',
            'prix' => 1000,
            'quantite' => 600,
            'statut' => 'actif',
        ]);

        $this->actingAs($user)->post(route('admin.lots-physiques.commander'), [
            'evenement_id' => $evenement->id,
            'quantites' => [$tarif->id => 400],
        ])->assertRedirect();

        $premier = LotPhysique::where('user_id', $user->id)->latest('id')->first();
        $this->assertSame(12000.0, (float) $premier->montant_commission);
        $this->assertSame(3.0, (float) $premier->commission_pourcentage);

        $this->actingAs($user)->post(route('admin.lots-physiques.commander'), [
            'evenement_id' => $evenement->id,
            'quantites' => [$tarif->id => 150],
        ])->assertRedirect();

        $second = LotPhysique::where('user_id', $user->id)->latest('id')->first();
        $this->assertSame(4500.0, (float) $second->montant_commission);
        $this->assertSame(3.0, (float) $second->commission_pourcentage);
        $this->assertEquals([
            ['quantite' => 150, 'taux' => 3.0, 'montant' => 4500.0],
        ], $second->commission_tranches);
    }
}
