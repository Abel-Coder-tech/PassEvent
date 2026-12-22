<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sur la fiche publique d'un événement, l'acheteur doit voir que l'organisateur
 * a été vérifié (profil et pièces justificatives validés par PaxEvent).
 */
class BadgeOrganisateurVerifieTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_badge_apparait_si_le_profil_est_valide_et_disparait_sinon(): void
    {
        $organisateur = User::factory()->create([
            'role' => 'admin',
            'statut' => 'actif',
            'type' => 'particulier',
        ]);

        $evenement = Evenement::create([
            'user_id' => $organisateur->id,
            'titre' => 'Concert vérifié',
            'slug' => 'concert-verifie-'.uniqid(),
            'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou',
            'capacite' => 100,
            'statut' => 'publié',
            'gratuit' => false,
        ]);

        $this->get(route('evenements.public.show', $evenement))
            ->assertOk()
            ->assertSee('Organisateur vérifié')
            ->assertSee('show-org-avatar', false)
            ->assertSee('show-org-verifie', false)
            ->assertSee('Une question ?', false);

        $organisateur->update(['statut' => 'en_attente']);

        $this->get(route('evenements.public.show', $evenement))
            ->assertOk()
            ->assertDontSee('Organisateur vérifié');
    }
}
