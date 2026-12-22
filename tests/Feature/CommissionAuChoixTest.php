<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\Tarif;
use App\Models\Ticket;
use App\Models\User;
use App\Services\CommissionAcheteur;
use App\Services\SoldeParEvenement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// L'organisateur choisit, par événement, qui paie les 4 % : lui, l'acheteur ou les deux
class CommissionAuChoixTest extends TestCase
{
    use RefreshDatabase;

    private User $org;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = User::factory()->create(['role' => 'admin', 'statut' => 'actif', 'commission_pourcentage' => 5]);
    }

    private function evenement(?float $part, bool $nouveau = true): Evenement
    {
        $e = Evenement::create(['user_id' => $this->org->id, 'titre' => 'Gala '.Str::random(5), 'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou', 'capacite' => 100, 'statut' => 'publié', 'gratuit' => false]);
        DB::table('evenement')->where('id', $e->id)->update(['commission_part_acheteur' => $part, 'commission_nouvelle_regle' => $nouveau]);

        return $e->fresh();
    }

    private function billet(Evenement $e, string $statut = 'payé', string $methode = 'mtn', float $montant = 5000): Ticket
    {
        return Ticket::create(['evenement_id' => $e->id, 'code_unique' => 'PAX-'.Str::random(8), 'qr_signature' => 's',
            'nom_acheteur' => 'A', 'email_acheteur' => 'a@t.t', 'montant' => $montant, 'quantite' => 1,
            'statut_paiement' => $statut, 'methode_paiement' => $methode, 'transaction_id' => Str::random(12), 'date_achat' => now()]);
    }

    public static function repartitions(): array
    {
        // part acheteur, nouveau régime, payé par l'acheteur, retirable par l'organisateur (billet à 5 000 F)
        return [
            'organisateur' => [0.0, true, 5000.0, 4800.0],
            'partage 1/3' => [1.0, true, 5050.0, 4850.0],
            'partage 2/2' => [2.0, true, 5100.0, 4900.0],
            'partage 3/1' => [3.0, true, 5150.0, 4950.0],
            'acheteur' => [4.0, true, 5200.0, 5000.0],
            'antérieur au choix' => [null, true, 5200.0, 5000.0],
            'ancien régime' => [null, false, 5000.0, 4750.0],
        ];
    }

    #[DataProvider('repartitions')]
    public function test_les_montants_concordent_partout(?float $part, bool $nouveau, float $paye, float $net): void
    {
        $e = $this->evenement($part, $nouveau);
        $billet = $this->billet($e);

        $this->assertSame($paye, CommissionAcheteur::totalCollection(collect([$billet->fresh()])));
        $this->assertEquals($net, $this->org->fresh()->soldeRetrait()['soldeDisponible']);
        $this->assertEquals($net, app(SoldeParEvenement::class)->pourOrganisateur($this->org)[$e->id]['net']);
        $this->assertEquals(5000 - $net, $this->org->fresh()->statsFinancieres()['commissionOrganisateur']);
        $this->assertEquals($paye - 5000, $this->org->fresh()->statsFinancieres()['commissionAcheteur']);
    }

    public function test_un_remboursement_laisse_sa_part_a_la_charge_de_l_organisateur(): void
    {
        $e = $this->evenement(2);
        $this->billet($e);
        $this->billet($e, 'remboursé');

        // 5 000 − 100 (billet vendu) − 100 (part perdue sur le billet remboursé)
        $this->assertEquals(4800, $this->org->fresh()->soldeRetrait()['soldeDisponible']);
        $this->assertEquals(4800, app(SoldeParEvenement::class)->pourOrganisateur($this->org)[$e->id]['net']);
    }

    public function test_un_remboursement_ne_coute_rien_quand_l_acheteur_paie_ou_pour_un_ancien_evenement(): void
    {
        foreach ([$this->evenement(4), $this->evenement(null), $this->evenement(null, false)] as $e) {
            $this->billet($e, 'remboursé');
        }

        $this->assertEquals(0, $this->org->fresh()->soldeRetrait()['commissionOrganisateur']);
    }

    public function test_en_especes_la_commission_reste_a_l_organisateur(): void
    {
        $billet = $this->billet($this->evenement(4), 'payé', 'especes')->fresh();

        $this->assertSame(0.0, CommissionAcheteur::surAcheteur($billet));
        $this->assertSame(200.0, CommissionAcheteur::surOrganisateur($billet));
    }

    public function test_le_choix_se_fige_a_la_premiere_vente(): void
    {
        $e = $this->evenement(0);
        $this->assertFalse($e->partCommissionVerrouillee());
        $this->billet($e, 'échoué');
        $this->assertFalse($e->partCommissionVerrouillee());
        $this->billet($e, 'en_attente');
        $this->assertTrue($e->partCommissionVerrouillee());

        $this->modifier($e, 'acheteur');
        $this->assertSame(0.0, (float) $e->fresh()->commission_part_acheteur);
    }

    public function test_le_choix_se_modifie_avant_la_vente_mais_pas_sur_un_ancien_evenement(): void
    {
        $e = $this->evenement(0);
        $this->modifier($e, 'acheteur');
        $this->assertSame(4.0, (float) $e->fresh()->commission_part_acheteur);

        $ancien = $this->evenement(null, false);
        $this->modifier($ancien, 'acheteur');
        $this->assertNull($ancien->fresh()->commission_part_acheteur);
    }

    private function modifier(Evenement $e, string $payeur): void
    {
        $this->actingAs($this->org)->put(route('admin.evenements.update', $e), [
            'type_evenement' => 'spectacle', 'categorie' => 'Festival', 'titre' => $e->titre, 'description' => 'D', 'gratuit' => 0,
            'lieu' => 'Cotonou', 'statut' => 'publié', 'duree' => 'un', 'date_event' => now()->addWeek()->format('Y-m-d\TH:i'), 'capacite' => 100,
            'tarifs' => [['nom' => 'Standard', 'prix' => 5000, 'qte' => 50]], 'commission_payeur' => $payeur,
        ])->assertSessionHasNoErrors();
    }

    public function test_la_creation_reprend_le_dernier_choix(): void
    {
        $this->actingAs($this->org)->get(route('admin.evenements.create'))->assertOk()
            ->assertViewHas('fraisCommission', fn ($f) => $f['payeur'] === 'organisateur' && $f['part'] === 2.0);
        $this->evenement(3);
        $this->get(route('admin.evenements.create'))
            ->assertViewHas('fraisCommission', fn ($f) => $f['payeur'] === 'partage' && $f['part'] === 3.0);
    }

    public function test_la_page_publique_n_annonce_les_frais_que_si_l_acheteur_en_paie(): void
    {
        foreach ([[0, false], [2, true]] as [$part, $visible]) {
            $e = $this->evenement($part);
            Tarif::create(['evenement_id' => $e->id, 'nom' => 'Standard', 'prix' => 5000, 'quantite_disponible' => 50]);
            $page = $this->get(route('evenements.public.show', $e))->assertOk();
            $visible ? $page->assertSee('Frais de service (2 %)') : $page->assertDontSee('Frais de service (');
        }
    }

    public function test_les_pages_de_l_organisateur_et_du_superadmin_s_affichent(): void
    {
        $e = $this->evenement(2);
        $this->billet($e);
        $this->actingAs($this->org);
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('admin.retraits.index'))->assertOk()->assertSee('Commission à votre charge');
        $this->get(route('admin.evenements.show', $e))->assertOk()->assertSee('vous 2 %, acheteur 2 %');
        $this->get(route('admin.evenements.edit', $e))->assertOk()->assertSee('Ventes commencées : choix bloqué');
    }
}
