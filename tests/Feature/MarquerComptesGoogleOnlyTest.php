<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarquerComptesGoogleOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_commande_marque_un_compte_google_existant(): void
    {
        $user = User::factory()->create([
            'email' => 'ancien-google@example.test',
            'google_only' => false,
        ]);

        $this->artisan('users:marquer-google-only', ['users' => [$user->email]])
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->google_only);
    }

    public function test_le_dry_run_ne_modifie_rien(): void
    {
        $user = User::factory()->create([
            'email' => 'ancien-google@example.test',
            'google_only' => false,
        ]);

        $this->artisan('users:marquer-google-only', ['users' => [$user->email], '--dry-run' => true])
            ->assertSuccessful();

        $this->assertFalse($user->fresh()->google_only);
    }
}
