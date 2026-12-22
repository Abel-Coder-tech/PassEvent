<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\AffiliateEventLink;
use App\Models\DemandeRemboursement;
use App\Models\Evenement;
use App\Models\MarketingAchat;
use App\Models\Tarif;
use App\Models\Ticket;
use App\Models\User;
use App\Services\FedapayService;
use App\Services\MarketingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

/**
 * Non-régression : paiement des packs marketing, répartition du cashback,
 * statistiques et soldes pendant un remboursement.
 */
class CorrectionsCalculsTest extends TestCase
{
    use RefreshDatabase;

    private User $org;

    private Evenement $evenement;

    private Tarif $tarif;

    private Affiliate $affilie;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
    }

    // ── Packs marketing ────────────────────────────────────────────────

    public function test_un_pack_n_est_jamais_active_sur_la_foi_de_l_url(): void
    {
        $achat = $this->commanderPack();

        $this->get(route('marketing.callback', ['reference' => $achat->reference_paiement, 'status' => 'approved']))
            ->assertSessionHas('error');
        $this->assertFalse($achat->fresh()->estPaye());

        // FedaPay injoignable ou transaction inconnue : même refus
        $this->simulerFedapay(null);
        $this->get(route('marketing.callback', ['reference' => $achat->reference_paiement, 'id' => '55', 'status' => 'approved']))
            ->assertSessionHas('error');
        $this->assertFalse($achat->fresh()->estPaye());
    }

    public function test_une_transaction_ne_paie_que_sa_propre_commande(): void
    {
        $premier = $this->commanderPack();
        $second = $this->commanderPack();

        // Paiement d'un billet
        $this->simulerFedapay(['id' => '55', 'status' => 'approved', 'amount' => 10000, 'custom_metadata' => ['ticket_id' => '1']]);
        $this->get(route('marketing.callback', ['reference' => $premier->reference_paiement, 'id' => '55']));
        $this->assertFalse($premier->fresh()->estPaye());

        // Transaction du premier pack présentée pour le second
        $this->simulerFedapay($this->transactionPack($premier));
        $this->get(route('marketing.callback', ['reference' => $second->reference_paiement, 'id' => '55']))->assertSessionHas('error');
        $this->assertFalse($second->fresh()->estPaye());

        // Montant ou statut incorrect
        $this->assertNull(MarketingService::confirmer(['amount' => 100] + $this->transactionPack($second)));
        $this->assertNull(MarketingService::confirmer(['status' => 'pending'] + $this->transactionPack($second)));
        $this->assertFalse($second->fresh()->estPaye());
    }

    public function test_le_webhook_credite_un_pack_une_seule_fois(): void
    {
        config(['services.fedapay.webhook_secret' => null]);
        $achat = $this->commanderPack();
        $tx = $this->transactionPack($achat);
        $this->simulerFedapay($tx);

        foreach ([1, 2] as $envoi) {
            $this->postJson('/paiement/webhook', ['name' => 'transaction.approved', 'entity' => $tx])
                ->assertOk()->assertJson(['status' => 'ok']);
        }
        $this->assertSame(500, MarketingService::solde($this->org->id, 'sms')['achetes']);

        // Le retour navigateur arrivé après le webhook affiche bien un succès
        $this->get(route('marketing.callback', ['reference' => $achat->reference_paiement, 'id' => '55']))
            ->assertSessionHas('success');
    }

    public function test_le_rapprochement_credite_un_pack_dont_le_webhook_s_est_perdu(): void
    {
        $achat = $this->commanderPack();
        $fedapay = Mockery::mock(FedapayService::class)->makePartial();
        $fedapay->shouldReceive('transactionsApprouvees')->andReturn([$this->transactionPack($achat)]);
        $this->app->instance(FedapayService::class, $fedapay);

        $this->artisan('paiements:rapprocher-fedapay', ['--dry-run' => true])->assertSuccessful();
        $this->assertFalse($achat->fresh()->estPaye());

        $this->artisan('paiements:rapprocher-fedapay')->assertSuccessful();
        $this->assertTrue($achat->fresh()->estPaye());
    }

    // ── Cashback ───────────────────────────────────────────────────────

    public function test_le_cashback_suit_le_taux_du_lien_et_non_celui_de_l_evenement(): void
    {
        // [taux événement, taux du lien, cashback, gain affilié] pour 10 000 F
        foreach ([[10, 2, 50.0, 150.0], [2, 10, 250.0, 750.0]] as [$tauxEvenement, $tauxLien, $cashback, $gain]) {
            $ticket = $this->payer($this->acheter($this->creerLien($tauxEvenement, $tauxLien)));
            $commission = AffiliateCommission::where('ticket_id', $ticket->id)->firstOrFail();

            $this->assertSame($cashback, (float) $ticket->cashback_montant);
            $this->assertSame($gain, (float) $commission->montant);
        }
    }

    public function test_le_cashback_du_billet_est_garde_si_l_affiliation_change_avant_le_paiement(): void
    {
        $ticket = $this->acheter($this->creerLien(10, 10));
        $this->evenement->update(['co_parrainage_actif' => false, 'co_parrainage_pourcentage' => null]);
        $this->payer($ticket);

        $commission = AffiliateCommission::firstOrFail();
        $this->assertSame(750.0, (float) $commission->montant);
        $this->assertSame(250.0, (float) $commission->cashback_montant);
        $this->assertSame(7.5, (float) $commission->pourcentage);
        // 10 000 − 1 000 d'affiliation, cashback compris
        $this->assertEquals(9000, $this->org->soldeRetrait()['soldeDisponible']);
    }

    public function test_le_recapitulatif_part_du_prix_avant_cashback(): void
    {
        $ticket = $this->acheter($this->creerLien(2, 2));

        $reponse = $this->withSession(['paiement_tickets' => [$ticket->id]])->get(route('paiement.show', $ticket->id))->assertOk();

        $this->assertSame(10000.0, $reponse->viewData('lignesCommande')->first()['montant']);
        $this->assertSame(50.0, $reponse->viewData('cashbackAffiliation'));
        // 10 000 − 50 + 400 de frais (4 % du prix normal)
        $this->assertSame(10350.0, $reponse->viewData('montantTotal'));
    }

    public function test_l_affilie_voit_le_taux_qu_il_touche_vraiment(): void
    {
        $this->creerLien(2, 2);

        $page = $this->actingAs($this->affilie, 'affiliate')->get(route('affiliate.evenements.show', $this->evenement))->assertOk();
        $this->assertSame(1.5, $page->viewData('commissionAffilie'));
        $ligne = $page->viewData('noteLignes')->first();
        $this->assertEquals(150, $ligne['part_affilie']);
        $this->assertEquals(9800, $ligne['part_organisateur']);

        // Événement sans lien : listes et page publique
        AffiliateEventLink::query()->delete();
        $this->get(route('affiliate.liens'))->assertOk()->assertSee('1,5 %');
        $this->get(route('affiliate.dashboard'))->assertOk()->assertSee('1,5 % / billet');
        $this->get(route('evenements.public.show', $this->evenement))->assertOk()->assertSee('1,5 % / billet');
    }

    public function test_les_frais_paxevent_portent_sur_le_prix_avant_cashback(): void
    {
        // Part acheteur => [payé par l'acheteur, solde organisateur] ; PaxEvent touche toujours 400 F
        foreach ([0 => [9950, 9400], 2 => [10150, 9600], 4 => [10350, 9800]] as $part => [$paye, $solde]) {
            $this->org = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
            $lien = $this->creerLien(2, 2);
            $this->evenement->update(['commission_part_acheteur' => $part]);
            $ticket = $this->payer($this->acheter($lien));
            $tickets = Ticket::whereKey($ticket->id)->with('evenement')->get();
            $evenements = Evenement::whereKey($this->evenement->id)->get();
            $bilan = app(\App\Services\BilanFinancier::class)->pourEvenements($evenements);

            $this->assertEquals($paye, \App\Services\CommissionAcheteur::totalCollection($tickets));
            $this->assertEquals(400, $bilan['commission_ventes']);
            $this->assertEquals($solde, $bilan['net_organisateur']);
            // Les trois calculs du solde concordent
            $this->assertEquals($solde, $this->org->soldeRetrait()['soldeDisponible']);
            $this->assertEquals($solde, app(\App\Services\SoldeParEvenement::class)->pourOrganisateur($this->org)[$this->evenement->id]['net']);

            // Remboursé : la part de l'organisateur reste due sur le même prix
            $ticket->update(['statut_paiement' => 'remboursé']);
            $this->assertEquals(400 - $part * 100, \App\Services\CommissionAcheteur::conserveeSurRembourses($evenements)->sum());
        }
    }

    public function test_aucun_lien_ne_marche_quand_l_organisateur_desactive_l_affiliation(): void
    {
        $lien = $this->creerLien(10, 10);
        $this->actingAs($this->org)->post(route('admin.evenements.coparrainage', $this->evenement))->assertSessionHas('success');
        $this->evenement->refresh();

        // Visite : ni clic ni attribution
        $this->get(route('evenements.public.show', ['evenement' => $this->evenement, 'ref' => $lien->code]))->assertOk()
            ->assertSessionMissing('affiliate_event_link_'.$this->evenement->id);
        $this->assertSame(0, (int) $lien->fresh()->clics);

        // Acheteur arrivé avant la désactivation : prix normal, aucune commission
        $ticket = $this->payer($this->acheter($lien));
        $this->assertSame(10000.0, (float) $ticket->montant);
        $this->assertSame(0.0, (float) $ticket->cashback_montant);
        $this->assertNull($ticket->affiliate_event_link_id);
        $this->assertSame(0, AffiliateCommission::count());

        $this->actingAs($this->affilie, 'affiliate')->get(route('affiliate.liens'))->assertOk()->assertSee('Désactivé par l\'organisateur', false);
    }

    public function test_a_la_reactivation_les_liens_prennent_le_nouveau_taux(): void
    {
        $lien = $this->creerLien(10, 10);
        $ancien = $this->payer($this->acheter($lien));
        $route = route('admin.evenements.coparrainage', $this->evenement);

        $this->actingAs($this->org)->post($route);
        $this->assertSame(10.0, (float) $lien->fresh()->pourcentage);
        $this->post($route, ['co_parrainage_pourcentage' => 5])->assertSessionHas('success');
        $this->assertSame(5.0, (float) $lien->fresh()->pourcentage);

        $this->evenement->refresh();
        $nouveau = $this->payer($this->acheter($lien));
        $gain = fn (Ticket $t) => (float) AffiliateCommission::where('ticket_id', $t->id)->value('montant');
        $this->assertSame(125.0, (float) $nouveau->cashback_montant);
        $this->assertSame(375.0, $gain($nouveau));
        $this->assertSame(750.0, $gain($ancien)); // déjà acquis : inchangé

        // Une modification sans rapport ne touche pas aux liens
        $lien->update(['pourcentage' => 8]);
        $this->evenement->update(['titre' => 'Nouveau titre']);
        $this->assertSame(8.0, (float) $lien->fresh()->pourcentage);
    }

    public static function nouveauxTaux(): array
    {
        // Nouveau taux (8 % au départ), cashback et gain affilié pour 10 000 F
        return ['hausse' => [20, 500.0, 1500.0], 'baisse' => [2, 50.0, 150.0]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('nouveauxTaux')]
    public function test_un_nouveau_taux_ne_touche_que_les_prochains_achats(float $taux, float $cashback, float $gainNouveau): void
    {
        $gain = fn (Ticket $t) => (float) AffiliateCommission::where('ticket_id', $t->id)->value('montant');
        $lien = $this->creerLien(8, 8);
        $paye = $this->payer($this->acheter($lien));
        $reserve = $this->acheter($lien);

        // Comme le formulaire : même part de cashback, nouveau taux
        $this->evenement->update(['co_parrainage_pourcentage' => $taux, 'cashback_pourcentage' => $taux * 0.25]);
        $this->assertSame($taux, (float) $lien->fresh()->pourcentage);

        // Déjà payé, ou réservé avant le changement et payé après : 200 F de cashback, 600 F pour l'affilié
        foreach ([$paye, $this->payer($reserve)] as $ancien) {
            $this->assertSame(200.0, (float) $ancien->fresh()->cashback_montant);
            $this->assertSame(9800.0, (float) $ancien->fresh()->montant);
            $this->assertSame(600.0, $gain($ancien));
        }

        $nouveau = $this->payer($this->acheter($lien));
        $this->assertSame($cashback, (float) $nouveau->cashback_montant);
        $this->assertSame($gainNouveau, $gain($nouveau));
    }

    public function test_un_evenement_deja_en_cours_garde_ses_regles(): void
    {
        // Co-parrainage ouvert avant le cashback : colonne à 0
        $lien = $this->creerLien(10, 10, 0);
        $ticket = $this->payer($this->acheter($lien));
        $this->assertSame(10000.0, (float) $ticket->montant);
        $this->assertSame(1000.0, (float) AffiliateCommission::where('ticket_id', $ticket->id)->value('montant'));
        $this->assertSame(10.0, $this->evenement->tauxNetAffilie());

        // Modifier l'événement, taux compris, n'introduit pas de cashback
        foreach ([10, 6] as $taux) {
            $this->actingAs($this->org)->put(route('admin.evenements.update', $this->evenement), [
                'titre' => 'Titre corrigé', 'date_event' => $this->evenement->date_event->format('Y-m-d\\TH:i'), 'lieu' => 'Cotonou',
                'capacite' => 100, 'statut' => 'publié', 'co_parrainage_actif' => 1, 'co_parrainage_pourcentage' => $taux,
                'categorie' => 'concert', 'type_evenement' => 'spectacle',
            ])->assertSessionHasNoErrors();
            $this->evenement->refresh();
            $this->assertSame((float) $taux, $this->evenement->co_parrainage_pourcentage);
            $this->assertSame(0.0, $this->evenement->partCashback());
        }
        $this->assertSame(10000.0, (float) $this->acheter($lien)->montant);
    }

    public function test_un_billet_remise_avant_la_nouvelle_regle_garde_son_montant_a_payer(): void
    {
        $this->creerLien(2, 2);
        $ticket = $this->billet('en_attente');
        $ticket->update(['montant' => 9950, 'cashback_montant' => 50]); // taux non figé
        $total = fn () => \App\Services\CommissionAcheteur::totalCollection(Ticket::whereKey($ticket->id)->with('evenement')->get());

        $this->assertSame(10348.0, $total()); // 4 % de 9 950, comme affiché à l'acheteur
        $ticket->update(['affiliation_pourcentage' => 2]);
        $this->assertSame(10350.0, $total());
    }

    public function test_un_lien_qui_marchait_deja_avant_la_mise_en_ligne_continue_de_marcher(): void
    {
        $lien = $this->creerLien(10, 10, 0);
        $this->evenement->forceFill(['co_parrainage_actif' => false])->save();
        $lienCoupe = AffiliateEventLink::find($lien->id);
        $this->assertFalse($lienCoupe->estUtilisable());

        // Rejoue la migration sur cette situation, comme en production
        $migration = require database_path('migrations/2026_12_25_000002_add_liens_affiliation_maintenus_to_evenement_table.php');
        $migration->down();
        $migration->up();
        $this->evenement = $this->evenement->fresh();
        $this->assertTrue($lien->fresh()->estUtilisable());

        $this->get(route('evenements.public.show', ['evenement' => $this->evenement, 'ref' => $lien->code]))
            ->assertSessionHas('affiliate_event_link_'.$this->evenement->id, $lien->id);
        $ticket = $this->payer($this->acheter($lien));
        $this->assertSame(10000.0, (float) $ticket->montant);
        $this->assertSame(1000.0, (float) AffiliateCommission::where('ticket_id', $ticket->id)->value('montant'));
        $this->actingAs($this->affilie, 'affiliate')->get(route('affiliate.liens'))->assertOk()->assertDontSee('Désactivé par', false);
        $this->actingAs($this->org)->get(route('admin.evenements.show', $this->evenement))->assertOk()->assertSee('déjà partagés continuent');

        // Réactivé puis désactivé par l'organisateur : cette fois, le lien est coupé
        $route = route('admin.evenements.coparrainage', $this->evenement);
        $this->post($route, ['co_parrainage_pourcentage' => 10])->assertSessionHas('success');
        $this->assertTrue($lien->fresh()->estUtilisable());
        $this->post($route);
        $this->assertFalse($lien->fresh()->estUtilisable());
    }

    // ── Statistiques et soldes ─────────────────────────────────────────

    public function test_un_remboursement_n_est_deduit_qu_une_fois_des_statistiques(): void
    {
        $this->creerLien(2, 2);
        $this->billet('payé');
        $this->billet('remboursé');

        $this->activerDayOfWeek();

        $resume = fn () => $this->actingAs($this->org)->get(route('statistiques.index'))->assertOk()->viewData('resumeFinancier');
        $this->assertEquals(10000, $resume()['net_reverser']);

        // Commission à la charge de l'organisateur : due aussi sur le billet remboursé
        $this->evenement->update(['commission_part_acheteur' => 0]);
        $this->assertEquals(9200, $resume()['net_reverser']);
        $this->assertEquals(9200, $this->org->soldeRetrait()['soldeDisponible']);
    }

    public function test_une_demande_couverte_par_le_solde_peut_etre_approuvee(): void
    {
        $this->creerLien(2, 2);
        $admin = User::factory()->create(['role' => 'super_admin', 'statut' => 'actif']);
        $premiere = $this->demander($this->billet('payé'));

        $this->actingAs($admin, 'superadmin')->post(route('superadmin.remboursements.approuver', $premiere));
        $this->assertSame('en_cours', $premiere->fresh()->statut);

        // Les AUTRES demandes ouvertes restent déduites
        $seconde = $this->demander($this->org->evenements()->first()->tickets()->first());
        $this->post(route('superadmin.remboursements.approuver', $seconde))->assertSessionHas('error');
        $this->assertSame('en_attente', $seconde->fresh()->statut);
    }

    public function test_l_argent_d_un_remboursement_en_cours_n_est_plus_retirable(): void
    {
        $this->creerLien(2, 2);
        $this->billet('payé');
        $demande = $this->demander($ticket = $this->billet('payé'));
        $solde = fn () => $this->org->soldeRetrait()['soldeDisponible'];

        $this->assertEquals(10000, $solde());
        $this->demander($ticket); // même billet demandé deux fois : compté une fois
        $this->assertEquals(10000, $solde());
        $this->actingAs($this->org)->get(route('admin.retraits.index'))->assertOk()->assertSee('Remboursements en cours');

        // Refusé : l'argent redevient retirable
        DemandeRemboursement::query()->update(['statut' => 'refuse']);
        $this->assertEquals(20000, $solde());

        // Remboursé : le billet sort des ventes, sans double déduction
        $demande->fresh()->update(['statut' => 'rembourse']);
        $ticket->update(['statut_paiement' => 'remboursé']);
        $this->assertEquals(10000, $solde());
    }

    public function test_le_net_a_reverser_correspond_au_solde_retirable(): void
    {
        $this->activerDayOfWeek();
        $lien = $this->creerLien(2, 2);
        $this->evenement->update(['commission_part_acheteur' => 0]);
        $this->payer($this->acheter($lien));
        $this->billet('payé')->update(['methode_paiement' => 'especes']);
        $this->billet('remboursé');

        $page = $this->actingAs($this->org)->get(route('statistiques.index'))->assertOk()
            ->assertSee('Commissions des affiliés')->assertSee('Déjà encaissé par vous');
        $resume = $page->viewData('resumeFinancier');

        // 19 950 vendus − 10 000 en espèces − 3 × 400 de commission − 150 d'affiliation
        $this->assertEquals(19950, $resume['revenus_bruts']);
        $this->assertEquals(8600, $resume['net_reverser']);
        $this->assertEquals($this->org->soldeRetrait()['soldeDisponible'], $resume['net_reverser']);
    }

    // ── Outils ─────────────────────────────────────────────────────────

    private function commanderPack(): MarketingAchat
    {
        $this->actingAs($this->org)->post(route('admin.marketing.commander'), ['type' => 'sms', 'pack' => 'demarrage']);

        return MarketingAchat::latest('id')->firstOrFail();
    }

    private function transactionPack(MarketingAchat $achat): array
    {
        return ['id' => '55', 'status' => 'approved', 'amount' => 10000, 'external_id' => $achat->reference_paiement,
            'custom_metadata' => ['type' => 'marketing', 'reference' => $achat->reference_paiement]];
    }

    private function simulerFedapay(?array $transaction): void
    {
        $fedapay = Mockery::mock(FedapayService::class)->makePartial();
        $fedapay->shouldReceive('getTransaction')->andReturn($transaction);
        $this->app->instance(FedapayService::class, $fedapay);
    }

    private function creerLien(float $tauxEvenement, float $tauxLien, float $partCashback = 0.25): AffiliateEventLink
    {
        $this->evenement = Evenement::create(['user_id' => $this->org->id, 'titre' => 'Concert '.Str::random(5), 'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou', 'capacite' => 100, 'statut' => 'publié', 'gratuit' => false,
            'co_parrainage_actif' => true, 'co_parrainage_pourcentage' => $tauxEvenement,
            'cashback_pourcentage' => round($tauxEvenement * $partCashback, 2), 'commission_part_acheteur' => 4])->fresh();
        $this->tarif = Tarif::create(['evenement_id' => $this->evenement->id, 'nom' => 'Standard', 'prix' => 10000,
            'quantite_disponible' => 100, 'quantite_vendue' => 0, 'statut' => 'actif']);
        $this->affilie = Affiliate::forceCreate(['nom' => 'Affilié', 'email' => Str::random(6).'@test.test',
            'code_parrainage' => Str::random(8), 'password' => bcrypt('secret')])->fresh();

        return AffiliateEventLink::create(['evenement_id' => $this->evenement->id, 'affiliate_id' => $this->affilie->id,
            'code' => Str::random(8), 'pourcentage' => $tauxLien, 'actif' => true]);
    }

    private function acheter(AffiliateEventLink $lien): Ticket
    {
        $this->withSession(['affiliate_event_link_'.$this->evenement->id => $lien->id])
            ->post(route('evenements.achat', $this->evenement), ['nom_acheteur' => 'Acheteur', 'email_acheteur' => 'acheteur@test.test',
                'whatsapp_acheteur' => '9700000000', 'lignes' => [$this->tarif->id => 1]])->assertRedirect();

        return Ticket::latest('id')->firstOrFail();
    }

    private function payer(Ticket $ticket): Ticket
    {
        $ticket = Ticket::findOrFail($ticket->id);
        $ticket->update(['statut_paiement' => 'payé', 'methode_paiement' => 'mtn']);

        return $ticket;
    }

    private function billet(string $statut): Ticket
    {
        return Ticket::forceCreate(['evenement_id' => $this->evenement->id, 'montant' => 10000, 'quantite' => 1,
            'statut_paiement' => $statut, 'methode_paiement' => 'mtn', 'code_unique' => Str::random(12), 'qr_signature' => Str::random(12),
            'email_acheteur' => 'client@test.test', 'date_achat' => now()]);
    }

    private function demander(Ticket $ticket): DemandeRemboursement
    {
        $demande = DemandeRemboursement::create(['organisateur_id' => $this->org->id, 'evenement_id' => $ticket->evenement_id,
            'type' => 'individuel', 'montant_total' => $ticket->montant, 'motif' => 'Empêchement', 'statut' => 'en_attente']);
        $demande->tickets()->attach($ticket->id);

        return $demande;
    }

    private function activerDayOfWeek(): void
    {
        // Fonction MySQL absente de SQLite, utilisée par le graphique des jours
        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $jour = fn ($date) => (int) date('w', strtotime((string) $date)) + 1;
        $pdo instanceof \Pdo\Sqlite ? $pdo->createFunction('DAYOFWEEK', $jour) : $pdo->sqliteCreateFunction('DAYOFWEEK', $jour);
    }
}
