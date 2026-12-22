<?php

namespace Tests\Feature;

use App\Models\CodePromo;
use App\Models\Evenement;
use App\Models\Tarif;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Génération de codes promo en 4 étapes avec règles métier strictes.
 */
class CodePromoWizardTest extends TestCase
{
    use RefreshDatabase;

    private function contexte(): array
    {
        $user = User::create([
            'nom' => 'Org promo',
            'email' => uniqid('promo-').'@paxevent.test',
            'mot_de_passe' => bcrypt('secret'),
            'role' => 'admin',
            'statut' => 'actif',
        ]);
        $evenement = Evenement::create([
            'user_id' => $user->id,
            'titre' => 'Concert promo',
            'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou',
            'capacite' => 200,
            'statut' => 'publié',
            'gratuit' => false,
        ]);
        $tarif = Tarif::create([
            'evenement_id' => $evenement->id,
            'nom' => 'Standard',
            'prix' => 5000,
            'quantite' => 200,
            'statut' => 'actif',
        ]);

        return [$user, $evenement, $tarif];
    }

    public function test_la_page_affiche_les_quatre_etapes(): void
    {
        [$user] = $this->contexte();

        $this->actingAs($user)->get(route('admin.codes-promos.create'))
            ->assertOk()
            ->assertSee('data-aller="evenement"', false)
            ->assertSee('data-aller="tarif"', false)
            ->assertSee('data-aller="reduction"', false)
            ->assertSee('data-aller="recap"', false)
            ->assertSee('cp-tarif-card', false)
            ->assertSee('cp-tarif-check', false);
    }

    public function test_la_generation_cree_les_codes(): void
    {
        [$user, $evenement, $tarif] = $this->contexte();

        $this->actingAs($user)->post(route('admin.codes-promos.store'), [
            'evenement_id' => $evenement->id,
            'tarif_id' => $tarif->id,
            'type_reduction' => 'pourcentage',
            'valeur_reduction' => 10,
            'count' => 3,
        ])->assertRedirect(route('admin.codes-promos.index'));

        $this->assertSame(3, CodePromo::count());
    }

    public function test_un_pourcentage_superieur_a_cent_est_refuse(): void
    {
        [$user, $evenement, $tarif] = $this->contexte();

        $this->actingAs($user)->post(route('admin.codes-promos.store'), [
            'evenement_id' => $evenement->id,
            'tarif_id' => $tarif->id,
            'type_reduction' => 'pourcentage',
            'valeur_reduction' => 110,
            'count' => 1,
        ])->assertSessionHasErrors('valeur_reduction');

        $this->assertSame(0, CodePromo::count());
    }

    public function test_une_reduction_fixe_ne_peut_pas_depasser_le_prix_du_tarif(): void
    {
        [$user, $evenement, $tarif] = $this->contexte();

        $this->actingAs($user)->post(route('admin.codes-promos.store'), [
            'evenement_id' => $evenement->id,
            'tarif_id' => $tarif->id,
            'type_reduction' => 'fixe',
            'valeur_reduction' => 6000,
            'count' => 1,
        ])->assertSessionHasErrors('valeur_reduction');

        $this->assertSame(0, CodePromo::count());
    }

    public function test_un_tarif_dun_autre_evenement_est_refuse(): void
    {
        [$user, $evenement] = $this->contexte();
        $autre = Evenement::create([
            'user_id' => $user->id,
            'titre' => 'Autre',
            'date_event' => now()->addMonth(),
            'lieu' => 'Cotonou',
            'capacite' => 50,
            'statut' => 'publié',
            'gratuit' => false,
        ]);
        $tarifAutre = Tarif::create([
            'evenement_id' => $autre->id,
            'nom' => 'Standard',
            'prix' => 2000,
            'quantite' => 50,
            'statut' => 'actif',
        ]);

        $this->actingAs($user)->post(route('admin.codes-promos.store'), [
            'evenement_id' => $evenement->id,
            'tarif_id' => $tarifAutre->id,
            'type_reduction' => 'pourcentage',
            'valeur_reduction' => 10,
            'count' => 1,
        ])->assertSessionHasErrors('tarif_id');

        $this->assertSame(0, CodePromo::count());
    }
}
