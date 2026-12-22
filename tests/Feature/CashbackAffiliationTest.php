<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\AffiliateEventLink;
use App\Models\Evenement;
use App\Models\Tarif;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AffiliationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Cashback acheteur prélevé sur la commission de l'affilié.
 * 2 % affichés = 0,5 % pour l'acheteur + 1,5 % pour l'affilié.
 */
class CashbackAffiliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_repartition_preleve_le_cashback_sur_la_commission(): void
    {
        $calcul = AffiliationService::repartir(10000, 2, 0.5);

        $this->assertSame(200.0, $calcul['brut']);
        $this->assertSame(50.0, $calcul['cashback']);
        $this->assertSame(150.0, $calcul['net']);
        $this->assertSame(1.5, $calcul['taux_net']);
    }

    public function test_le_cashback_est_plafonne_a_la_commission(): void
    {
        $calcul = AffiliationService::repartir(10000, 2, 5);

        $this->assertSame(200.0, $calcul['cashback']); // plafonné au taux de commission (2 %)
        $this->assertSame(0.0, $calcul['net']);
        $this->assertSame(0.0, $calcul['taux_net']);
    }

    public function test_un_billet_paye_via_lien_cree_commission_nette_et_cashback(): void
    {
        $organisateur = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
        $evenement = Evenement::create([
            'user_id' => $organisateur->id,
            'titre' => 'Concert cashback',
            'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou',
            'capacite' => 100,
            'statut' => 'publié',
            'gratuit' => false,
            'co_parrainage_actif' => true,
            'co_parrainage_pourcentage' => 2,
            'cashback_pourcentage' => 0.5,
        ]);
        $affilie = Affiliate::forceCreate([
            'nom' => 'Affilié',
            'email' => 'aff'.Str::random(5).'@test.test',
            'code_parrainage' => 'AFF'.Str::random(5),
            'password' => bcrypt('secret'),
        ]);
        $lien = AffiliateEventLink::create([
            'evenement_id' => $evenement->id,
            'affiliate_id' => $affilie->id,
            'code' => 'LIEN'.Str::random(5),
            'pourcentage' => 2,
            'actif' => true,
        ]);
        $ticket = Ticket::forceCreate([
            'evenement_id' => $evenement->id,
            'montant' => 9950,
            'cashback_montant' => 50,
            'quantite' => 1,
            'statut_paiement' => 'payé',
            'methode_paiement' => 'mtn',
            'affiliate_event_link_id' => $lien->id,
            'email_acheteur' => 'acheteur'.Str::random(5).'@test.test',
            'code_unique' => 'PAX'.Str::random(8),
            'qr_signature' => Str::random(20),
            'date_achat' => now(),
        ]);

        app(AffiliationService::class)->enregistrerPourTicket($ticket);

        $commission = AffiliateCommission::firstOrFail();
        $this->assertSame(150.0, (float) $commission->montant);
        $this->assertSame(50.0, (float) $commission->cashback_montant);
        $this->assertSame(1.5, (float) $commission->pourcentage);
        $this->assertSame(10000.0, (float) $commission->base_montant);
    }

    public function test_un_affilie_n_a_pas_de_cashback_sur_son_propre_achat(): void
    {
        $organisateur = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
        $evenement = Evenement::create([
            'user_id' => $organisateur->id,
            'titre' => 'Concert auto',
            'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou',
            'capacite' => 100,
            'statut' => 'publié',
            'gratuit' => false,
            'co_parrainage_actif' => true,
            'co_parrainage_pourcentage' => 2,
            'cashback_pourcentage' => 0.5,
        ]);
        $email = 'moi'.Str::random(5).'@test.test';
        $affilie = Affiliate::forceCreate([
            'nom' => 'Affilié',
            'email' => $email,
            'code_parrainage' => 'AFF'.Str::random(5),
            'password' => bcrypt('secret'),
        ]);
        $lien = AffiliateEventLink::create([
            'evenement_id' => $evenement->id,
            'affiliate_id' => $affilie->id,
            'code' => 'LIEN'.Str::random(5),
            'pourcentage' => 2,
            'actif' => true,
        ]);
        $ticket = Ticket::forceCreate([
            'evenement_id' => $evenement->id,
            'montant' => 9950,
            'cashback_montant' => 50,
            'quantite' => 1,
            'statut_paiement' => 'payé',
            'methode_paiement' => 'mtn',
            'affiliate_event_link_id' => $lien->id,
            'email_acheteur' => $email,
            'code_unique' => 'PAX'.Str::random(8),
            'qr_signature' => Str::random(20),
            'date_achat' => now(),
        ]);

        app(AffiliationService::class)->enregistrerPourTicket($ticket);

        $this->assertSame(0, AffiliateCommission::count());
    }
    public function test_lachat_via_lien_applique_le_cashback_au_prix_paye(): void
    {
        $organisateur = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
        $evenement = Evenement::create([
            'user_id' => $organisateur->id,
            'titre' => 'Achat cashback',
            'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou',
            'capacite' => 100,
            'statut' => 'publié',
            'gratuit' => false,
            'co_parrainage_actif' => true,
            'co_parrainage_pourcentage' => 2,
            'cashback_pourcentage' => 0.5,
        ]);
        $tarif = Tarif::create([
            'evenement_id' => $evenement->id,
            'nom' => 'Standard',
            'prix' => 10000,
            'quantite_disponible' => 100,
            'quantite_vendue' => 0,
            'statut' => 'actif',
        ]);
        $affilie = Affiliate::forceCreate([
            'nom' => 'Affilié',
            'email' => 'aff'.Str::random(5).'@test.test',
            'code_parrainage' => 'AFF'.Str::random(5),
            'password' => bcrypt('secret'),
        ]);
        $lien = AffiliateEventLink::create([
            'evenement_id' => $evenement->id,
            'affiliate_id' => $affilie->id,
            'code' => 'LIEN'.Str::random(5),
            'pourcentage' => 2,
            'actif' => true,
        ]);

        $this->withSession(['affiliate_event_link_'.$evenement->id => $lien->id])
            ->post(route('evenements.achat', $evenement), [
                'nom_acheteur' => 'Acheteur Test',
                'email_acheteur' => 'acheteur'.Str::random(5).'@test.test',
                'whatsapp_acheteur' => '9700000000',
                'lignes' => [$tarif->id => 1],
            ])->assertRedirect();

        $ticket = Ticket::firstOrFail();
        $this->assertSame(9950.0, (float) $ticket->montant);
        $this->assertSame(50.0, (float) $ticket->cashback_montant);
        $this->assertSame($lien->id, (int) $ticket->affiliate_event_link_id);
    }

    public function test_le_cashback_est_toujours_25_pourcent_de_la_commission(): void
    {
        $evenement = new Evenement(['co_parrainage_pourcentage' => 2, 'cashback_pourcentage' => 0.5]);
        $this->assertSame(0.25, $evenement->partCashback());
        $this->assertSame(1.5, $evenement->tauxNetAffilie());

        $evenement = new Evenement(['co_parrainage_pourcentage' => 2.5, 'cashback_pourcentage' => 0.63]);
        $this->assertSame(0.25, $evenement->partCashback());

        // Co-parrainage antérieur au cashback : tout pour l'affilié
        $evenement = new Evenement(['co_parrainage_pourcentage' => 3, 'cashback_pourcentage' => 0]);
        $this->assertSame(3.0, $evenement->tauxNetAffilie());
    }

}
