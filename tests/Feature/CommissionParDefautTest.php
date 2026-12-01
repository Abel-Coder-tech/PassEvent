<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// La commission PaxEvent n'est plus codée en dur : événement > organisateur > réglage super admin
class CommissionParDefautTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_commission_suit_le_reglage_du_super_admin_puis_les_taux_propres(): void
    {
        $org = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
        $e = Evenement::create(['user_id' => $org->id, 'titre' => 'Concert', 'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou', 'capacite' => 100, 'statut' => 'publié', 'gratuit' => false]);

        $this->assertSame(5.0, $e->fresh()->commissionEffective()); // taux initial

        Setting::set('commission_defaut', 8);
        $this->assertSame(8.0, $e->fresh()->commissionEffective());
        $this->assertSame(8.0, $org->fresh()->commissionPourcentage());

        $org->update(['commission_pourcentage' => 6]);
        $this->assertSame(6.0, $e->fresh()->commissionEffective());

        $e->update(['commission_pourcentage' => 5]);
        $this->assertSame(5.0, $e->fresh()->commissionEffective());
    }

    public function test_le_super_admin_modifie_le_taux_par_defaut(): void
    {
        $sa = User::factory()->create(['role' => 'super_admin', 'statut' => 'actif']);

        $this->actingAs($sa, 'superadmin')
            ->put(route('superadmin.parametres.commission-defaut.update'), ['commission_defaut' => 4.5])
            ->assertSessionHasNoErrors();
        $this->assertSame(4.5, Setting::commissionParDefaut());

        $this->actingAs($sa, 'superadmin')
            ->put(route('superadmin.parametres.commission-defaut.update'), ['commission_defaut' => 6])
            ->assertSessionHasErrors('commission_defaut'); // plafond : 5 %
    }
}
