<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LotsPhysiquesAssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_boutons_generer_et_demander_ouvrent_l_assistant(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);

        $this->actingAs($user)->get(route('admin.lots-physiques.generer'))
            ->assertOk()
            ->assertSee('data-etape="quantites"', false)
            ->assertSee('data-aller="template"', false)
            ->assertSee('data-aller="recap"', false);

        $this->actingAs($user)->get(route('admin.lots-physiques.demander'))
            ->assertOk()
            ->assertSee('data-etape="template"', false)
            ->assertSee("Je souhaite l'impression de mes tickets", false);
    }
}
