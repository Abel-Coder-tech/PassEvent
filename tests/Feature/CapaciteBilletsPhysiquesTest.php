<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\EvenementDate;
use App\Models\LotPhysique;
use App\Models\Tarif;
use App\Models\Ticket;
use App\Models\User;
use App\Services\LotAutoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Les billets physiques des lots de la plateforme prélèvent la capacité en ligne.
class CapaciteBilletsPhysiquesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_un_lot_genere_occupe_la_capacite_et_bloque_la_vente_en_ligne(): void
    {
        [$organisateur, $evenement, $tarif] = $this->evenementSimple(10, 10);
        $superadmin = User::factory()->create(['role' => 'super_admin', 'statut' => 'actif']);

        $this->actingAs($superadmin, 'superadmin')->post(route('superadmin.tickets-physiques.store'), [
            'user_id' => $organisateur->id,
            'evenement_id' => $evenement->id,
            'tarif_id' => $tarif->id,
            'nom' => 'Imprimerie',
            'quantite' => 4,
        ])->assertSessionHasNoErrors();

        $this->assertSame(4, Ticket::where('lot_physique_id', LotPhysique::first()->id)->count());
        $this->assertSame(6, $evenement->fresh()->placesRestantesTotales());
        $this->assertSame(6, $tarif->fresh()->stockRestant());

        $this->actingAs($superadmin, 'superadmin')->post(route('superadmin.tickets-physiques.store'), [
            'user_id' => $organisateur->id,
            'evenement_id' => $evenement->id,
            'tarif_id' => $tarif->id,
            'nom' => 'Trop grand',
            'quantite' => 7,
        ])->assertSessionHasErrors('quantite');
        $this->assertSame(1, LotPhysique::count());

        $this->creerTicket($evenement->id, $tarif->id, 6);
        $this->assertTrue($evenement->fresh()->estComplet());
        $this->assertFalse($evenement->fresh()->aPlacePour($tarif->fresh(), 1));
    }

    public function test_les_cartes_publiques_affichent_les_places_restantes_apres_billets_physiques(): void
    {
        [, $evenement, $tarif] = $this->evenementSimple(10, 10);
        $this->creerTicket($evenement->id, $tarif->id, 4);

        // Le compteur historique reste à 0 : la carte doit lire les billets actifs,
        // comme la fiche de l'événement.
        $this->assertSame(0, (int) $evenement->quota_vendu);

        $this->get(route('accueil'))
            ->assertOk()
            ->assertSee('Concert capacité')
            ->assertSee('6 places')
            ->assertSee('40%');
    }

    public function test_un_billet_physique_suit_le_jour_de_son_tarif_et_un_pack_couvre_tous_les_jours(): void
    {
        [$organisateur, $evenement] = $this->evenementSimple(10, 10);
        $jour1 = EvenementDate::create(['evenement_id' => $evenement->id, 'date_debut' => now()->addDay(), 'ordre' => 0]);
        $jour2 = EvenementDate::create(['evenement_id' => $evenement->id, 'date_debut' => now()->addDays(2), 'ordre' => 1]);

        $tarifJour1 = $this->creerTarif($evenement->id, 'Jour 1', $jour1->id);
        $tarifJour2 = $this->creerTarif($evenement->id, 'Jour 2', $jour2->id);
        $pack = $this->creerTarif($evenement->id, 'Pack 2 jours', null);

        $superadmin = User::factory()->create(['role' => 'super_admin', 'statut' => 'actif']);
        $this->actingAs($superadmin, 'superadmin')->post(route('superadmin.tickets-physiques.store'), [
            'user_id' => $organisateur->id,
            'evenement_id' => $evenement->id,
            'tarif_id' => $tarifJour2->id,
            'nom' => 'Lot jour 2',
            'quantite' => 3,
        ])->assertSessionHasNoErrors();

        $this->assertSame(3, Ticket::where('evenement_date_id', $jour2->id)->count());
        $this->assertSame(0, $evenement->fresh()->occupationJour($jour1->fresh()));
        $this->assertSame(3, $evenement->fresh()->occupationJour($jour2->fresh()));

        $this->creerTicket($evenement->id, $tarifJour1->id, 2, ['evenement_date_id' => $jour1->id]);
        $this->creerTicket($evenement->id, $pack->id, 2, ['evenement_date_id' => null]);

        $evenement->refresh();
        $this->assertSame(4, $evenement->occupationJour($jour1));
        $this->assertSame(5, $evenement->occupationJour($jour2));
        $this->assertSame(5, $evenement->placesRestantesPourTarif($pack));
        $this->assertSame(5, $evenement->placesRestantesPourTarif($tarifJour2));
    }

    public function test_la_commande_reserve_les_places_avant_paiement_et_les_libere_a_lecheance(): void
    {
        [$organisateur, $evenement, $tarif] = $this->evenementSimple(10, 10);
        $this->creerTicket($evenement->id, $tarif->id, 8);

        $this->actingAs($organisateur)->post(route('admin.lots-physiques.commander'), [
            'evenement_id' => $evenement->id,
            'quantites' => [$tarif->id => 3],
        ])->assertSessionHasErrors('quantites');
        $this->assertSame(0, LotPhysique::count());

        $this->actingAs($organisateur)->post(route('admin.lots-physiques.commander'), [
            'evenement_id' => $evenement->id,
            'quantites' => [$tarif->id => 2],
        ])->assertSessionHasNoErrors();

        $lot = LotPhysique::firstOrFail();
        $reserves = $lot->tickets()->get();
        $this->assertCount(2, $reserves);
        $this->assertTrue($reserves->every(fn (Ticket $t) => $t->statut_paiement === 'en_attente'
            && str_starts_with((string) $t->code_unique, Ticket::PREFIXE_RESERVATION)
            && $t->reservation_expire_le?->isFuture()
            && $t->compte_capacite));
        $this->assertSame(0, $evenement->fresh()->placesRestantesTotales());

        DB::table('ticket')->whereIn('id', $reserves->pluck('id'))
            ->update(['reservation_expire_le' => now()->subMinute()]);

        $this->assertSame(2, $evenement->fresh()->placesRestantesTotales());
    }

    public function test_la_confirmation_active_les_billets_reserves_sans_les_dupliquer(): void
    {
        [, $evenement, $tarif] = $this->evenementSimple(20, 20);
        $lot = LotPhysique::create([
            'user_id' => $evenement->user_id,
            'evenement_id' => $evenement->id,
            'tarif_id' => $tarif->id,
            'nom' => 'Lot', 'quantite' => 2, 'statut' => LotPhysique::STATUT_ATTENTE_PAIEMENT,
            'auto_genere' => true,
        ]);
        app(\App\Services\ReservationLotPhysiqueService::class)->reserver($evenement, collect([$lot]));

        $this->assertTrue(LotAutoService::confirmerLots(collect([$lot]), 'TX-TEST'));
        $tickets = $lot->tickets()->get();
        $this->assertCount(2, $tickets);
        $this->assertTrue($tickets->every(fn (Ticket $t) => $t->statut_paiement === 'payé'
            && str_starts_with((string) $t->code_unique, 'PAX-')
            && $t->reservation_expire_le === null
            && $t->methode_paiement === 'especes'));
        $this->assertSame(2, $tickets->pluck('code_unique')->unique()->count());
        $this->assertSame(LotPhysique::STATUT_TRANSMIS, $lot->fresh()->statut);
        $this->assertSame(18, $evenement->fresh()->placesRestantesTotales());

        // Callback et webhook simultanés : aucun doublon.
        $this->assertFalse(LotAutoService::confirmerLots(collect([$lot->fresh()]), 'TX-TEST'));
        $this->assertSame(2, $lot->tickets()->count());
    }

    public function test_annuler_un_billet_physique_rend_la_place(): void
    {
        [$organisateur, $evenement, $tarif] = $this->evenementSimple(5, 5);
        $lot = LotPhysique::create([
            'user_id' => $organisateur->id, 'evenement_id' => $evenement->id, 'tarif_id' => $tarif->id,
            'nom' => 'Lot', 'quantite' => 5, 'statut' => LotPhysique::STATUT_PAYE, 'auto_genere' => true,
        ]);
        for ($i = 0; $i < 5; $i++) {
            $this->creerTicket($evenement->id, $tarif->id, 1, ['lot_physique_id' => $lot->id]);
        }
        $this->assertTrue($evenement->fresh()->estComplet());

        $ticket = $lot->tickets()->first();
        $this->actingAs($organisateur)->post(route('tickets.annuler', $ticket))->assertSessionHasNoErrors();

        $this->assertFalse($evenement->fresh()->estComplet());
        $this->assertSame(1, $evenement->fresh()->placesRestantesTotales());
    }

    public function test_un_tarif_epuise_par_des_billets_physiques_saffiche_epuise_sur_la_page_publique(): void
    {
        [, $evenement, $tarif] = $this->evenementSimple(20, 5);
        $this->creerTicket($evenement->id, $tarif->id, 5);

        // L'événement a encore de la place, mais le stock du tarif est épuisé
        // par les billets physiques : la ligne doit être marquée « Épuisé ».
        $this->assertSame(0, $tarif->fresh()->stockRestant());
        $this->assertSame(15, $evenement->fresh()->placesRestantesTotales());

        $this->get(route('evenements.public.show', $evenement))
            ->assertOk()
            ->assertSee(__('Épuisé'));
    }

    public function test_les_qr_hors_plateforme_restent_hors_jauge(): void
    {
        [, $evenement, $tarif] = $this->evenementSimple(5, 5);
        $lotExterne = LotPhysique::create([
            'nom' => 'Externe', 'quantite' => 2, 'statut' => LotPhysique::STATUT_TRANSMIS,
            'externe' => true, 'auto_genere' => true,
        ]);
        $this->creerTicket($evenement->id, $tarif->id, 2, [
            'lot_physique_id' => $lotExterne->id,
            'compte_capacite' => false,
        ]);

        $this->assertSame(5, $evenement->fresh()->placesRestantesTotales());
        $this->assertSame(5, $tarif->fresh()->stockRestant());

        $superadmin = User::factory()->create(['role' => 'super_admin', 'statut' => 'actif']);
        $interne = Evenement::create([
            'user_id' => $superadmin->id, 'titre' => 'Gala interne', 'date_event' => now()->addWeek(),
            'lieu' => 'Porto-Novo', 'slug' => 'gala-interne-'.uniqid(),
            'capacite' => 30, 'statut' => 'publié', 'gratuit' => false, 'interne' => true,
        ]);
        $tarifInterne = $this->creerTarif($interne->id, 'Standard', null);

        $this->actingAs($superadmin, 'superadmin')->post(route('superadmin.qr-externes.store'), [
            'evenement_id' => $interne->id,
            'quantites' => [$tarifInterne->id => 2],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Ticket::where('evenement_id', $interne->id)
            ->where('compte_capacite', false)->count());
        $this->assertSame(30, $interne->fresh()->placesRestantesTotales());
    }

    /** @return array{0: User, 1: Evenement, 2: Tarif} */
    private function evenementSimple(int $capacite, int $stock): array
    {
        $organisateur = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
        $evenement = Evenement::create([
            'user_id' => $organisateur->id,
            'titre' => 'Concert capacité',
            'slug' => 'concert-capacite-'.uniqid(),
            'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou',
            'capacite' => $capacite,
            'statut' => 'publié',
            'gratuit' => false,
        ]);
        $tarif = $this->creerTarif($evenement->id, 'Standard', null, $stock);

        return [$organisateur, $evenement, $tarif];
    }

    private function creerTarif(int $evenementId, string $nom, ?int $jourId, ?int $stock = null): Tarif
    {
        return Tarif::create([
            'evenement_id' => $evenementId,
            'evenement_date_id' => $jourId,
            'nom' => $nom,
            'categorie' => 'etudiant',
            'prix' => 5000,
            'quantite_disponible' => $stock,
            'statut' => 'actif',
        ]);
    }

    private function creerTicket(int $evenementId, int $tarifId, int $quantite, array $overrides = []): void
    {
        DB::table('ticket')->insert(array_merge([
            'evenement_id' => $evenementId,
            'tarif_id' => $tarifId,
            'code_unique' => 'PAX-'.strtoupper(uniqid()),
            'qr_signature' => 'signature-test',
            'nom_tarif' => 'Standard',
            'montant' => 5000,
            'montant_reduction' => 0,
            'quantite' => $quantite,
            'statut_paiement' => 'payé',
            'methode_paiement' => 'especes',
            'type_paiement' => 'especes',
            'utilise' => false,
            'date_achat' => now(),
            'source' => 'physique',
            'compte_capacite' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
