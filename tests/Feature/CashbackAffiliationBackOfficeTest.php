<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashbackAffiliationBackOfficeTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_vues_affiliation_affichent_le_cashback(): void
    {
        $superadmin = User::factory()->create([
            'role' => 'super_admin',
            'statut' => 'actif',
        ]);

        $this->actingAs($superadmin, 'superadmin')
            ->get(route('superadmin.affiliations.dashboard'))
            ->assertOk()
            ->assertSee('Cashback')
            ->assertSee('25 % reversé au client');

        $this->actingAs($superadmin, 'superadmin')
            ->get(route('superadmin.affiliations.commissions'))
            ->assertOk()
            ->assertSee('Cashback')
            ->assertSee('title="Cashback acheteur"', false);
    }
}
