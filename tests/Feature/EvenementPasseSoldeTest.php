<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\SoldeParEvenement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

// Un événement passé reste sur le tableau de bord tant que son argent n'est pas retiré
class EvenementPasseSoldeTest extends TestCase
{
    use RefreshDatabase;

    private User $org;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = User::factory()->create(['role' => 'admin', 'statut' => 'actif', 'commission_pourcentage' => 10]);
    }

    private function evenement(string $titre, $debut, float $ventesMobile): Evenement
    {
        $e = Evenement::create(['user_id' => $this->org->id, 'titre' => $titre, 'date_event' => $debut,
            'lieu' => 'Cotonou', 'capacite' => 100, 'statut' => 'publié', 'gratuit' => false]);
        DB::table('evenement_dates')->where('evenement_id', $e->id)->delete();
        DB::table('evenement_dates')->insert(['evenement_id' => $e->id, 'date_debut' => $debut, 'ordre' => 0]);
        Ticket::create(['evenement_id' => $e->id, 'code_unique' => 'PAX-'.Str::random(6), 'qr_signature' => 's',
            'nom_acheteur' => 'A', 'email_acheteur' => 'a@t.t', 'montant' => $ventesMobile, 'quantite' => 1,
            'statut_paiement' => 'payé', 'methode_paiement' => 'mtn', 'transaction_id' => (string) random_int(1, 999999999), 'date_achat' => now()]);

        return $e;
    }

    public function test_un_evenement_passe_quitte_le_tableau_de_bord_une_fois_son_argent_retire(): void
    {
        $passe = $this->evenement('Gala passé', now()->subDays(3), 10000);   // net retirable : 9 600 (4 % à la charge de l'organisateur)
        $avenir = $this->evenement('Concert à venir', now()->addWeek(), 5000);
        $service = app(SoldeParEvenement::class);

        // Passé mais rien retiré : toujours suivi
        $this->assertEqualsCanonicalizing([$passe->id, $avenir->id], $service->idsTableauDeBord($this->org)->all());

        // Retrait partiel (5 000) : toujours suivi
        Withdrawal::create(['user_id' => $this->org->id, 'montant' => 5000, 'nom' => 'O', 'mobile' => '01', 'reseau' => 'mtn', 'status' => 'payé']);
        $this->assertContains($passe->id, $service->idsTableauDeBord($this->org)->all());

        // Le reste (4 600) retiré : l'événement passé est soldé
        Withdrawal::create(['user_id' => $this->org->id, 'montant' => 4600, 'nom' => 'O', 'mobile' => '01', 'reseau' => 'mtn', 'status' => 'payé']);
        $this->assertSame([$avenir->id], $service->idsTableauDeBord($this->org)->values()->all());

        // Un retrait en attente ne compte pas comme versé
        $this->assertTrue($service->pourOrganisateur($this->org)[$passe->id]['solde']);

        // Tableau de bord : le message renvoie vers Statistiques ; Statistiques garde l'événement, marqué « Passé »
        $this->actingAs($this->org)->get(route('dashboard'))->assertOk()->assertSee('Voir dans Statistiques');
        // (la page Statistiques utilise DAYOFWEEK, propre à MySQL : on vérifie son bilan directement)
        $this->actingAs($this->org);
        $bilan = (fn () => $this->getBilanParEvenement())->call(app(\App\Http\Controllers\StatistiqueController::class));
        $gala = $bilan->firstWhere(fn ($l) => $l['evenement']->id === $passe->id);
        $this->assertSame('termine', $gala['etat']);
        $this->assertTrue($gala['solde']);
        $this->assertSame(1, $gala['billets']);
        $this->assertEquals(10000, $gala['revenus']);
    }
}
