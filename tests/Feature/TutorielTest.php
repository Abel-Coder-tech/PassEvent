<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TutorielTest extends TestCase
{
    use RefreshDatabase;

    private function organisateur(): User
    {
        return User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
    }

    public function test_la_visite_s_affiche_a_la_premiere_connexion(): void
    {
        $this->actingAs($this->organisateur())->get(route('dashboard'))
            ->assertOk()->assertSee('id="tuto"', false);
    }

    public function test_une_fois_fermee_elle_ne_revient_plus(): void
    {
        $this->app['env'] = 'testing';
        $user = $this->organisateur();

        $this->actingAs($user)->post(route('tutoriel.termine'))->assertNoContent();

        $this->assertNotNull($user->fresh()->tutoriel_vu_le);
        $this->actingAs($user->fresh())->get(route('dashboard'))
            ->assertOk()->assertDontSee('id="tuto"', false);
    }

    public function test_seulement_sur_le_tableau_de_bord(): void
    {
        $this->actingAs($this->organisateur())->get(route('tickets.index'))
            ->assertOk()->assertDontSee('id="tuto"', false);
    }


    public function test_elle_peut_etre_relancee_depuis_le_menu(): void
    {
        $user = $this->organisateur();
        $user->forceFill(['tutoriel_vu_le' => now()])->save();

        $this->actingAs($user)->get(route('dashboard', ['visite' => 1]))
            ->assertOk()->assertSee('id="tuto"', false);
    }
}
