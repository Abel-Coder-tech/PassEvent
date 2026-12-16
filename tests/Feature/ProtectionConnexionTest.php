<?php

namespace Tests\Feature;

use App\Models\JournalSecurite;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Brute force + contournement par rotation d'IP :
 * le verrou doit suivre le COMPTE, pas l'adresse IP.
 */
class ProtectionConnexionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $t) {
                $t->id();
                $t->softDeletes();
                $t->string('nom');
                $t->string('email')->unique();
                $t->string('mot_de_passe')->nullable();
                $t->string('role')->default('admin');
                $t->string('statut')->default('valide');
                $t->timestamps();
            });
        }

        foreach (['journal_securite', 'ips_bloquees'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('journal_securite', function (Blueprint $t) {
            $t->id();
            $t->string('type', 30);
            $t->string('regle', 60)->nullable();
            $t->string('ip', 45);
            $t->string('methode', 10);
            $t->string('url', 2000);
            $t->string('espace', 30)->nullable();
            $t->string('identifiant')->nullable();
            $t->text('donnees')->nullable();
            $t->string('user_agent', 500)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('ips_bloquees', function (Blueprint $t) {
            $t->id();
            $t->string('ip', 45)->unique();
            $t->string('motif')->nullable();
            $t->string('bloque_par')->nullable();
            $t->timestamp('expire_le')->nullable();
            $t->timestamps();
        });

        Cache::flush();
        Mail::fake();
    }

    private function user(string $email): User
    {
        return User::create([
            'nom' => 'Test',
            'email' => $email,
            'mot_de_passe' => Hash::make('bon-mot-de-passe'),
            'role' => 'organisateur',
            'statut' => 'valide',
        ]);
    }

    // 5 échecs, 5 IP différentes : le compte est quand même bloqué.
    public function test_les_echecs_suivent_le_compte_pas_l_ip(): void
    {
        config()->set('securite.seuil_rotation_ip', 99); // on isole le verrou par compte
        $this->user('victime@test.test');

        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.'.($i + 1)])
                ->from('/login')
                ->post('/login', ['email' => 'victime@test.test', 'mot_de_passe' => 'mauvais'])
                ->assertSessionHasErrors('mot_de_passe');
        }

        // 6e tentative : défi anti-robot (pas un simple message d'erreur).
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])
            ->from('/login')
            ->post('/login', ['email' => 'victime@test.test', 'mot_de_passe' => 'mauvais'])
            ->assertStatus(429)
            ->assertSee('Vérification de sécurité');

        $this->assertDatabaseHas('journal_securite', ['type' => 'connexion_bloquee', 'regle' => 'trop_d_essais_compte']);
    }

    // Un autre compte n'est pas touché par les échecs du premier.
    public function test_un_autre_compte_reste_connectable(): void
    {
        $this->user('victime@test.test');
        $this->user('autre@test.test');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'victime@test.test', 'mot_de_passe' => 'mauvais']);
        }

        $this->post('/login', ['email' => 'autre@test.test', 'mot_de_passe' => 'bon-mot-de-passe'])
            ->assertRedirect(route('dashboard'));
    }

    // 3 IP distinctes sur le même compte -> verrou allongé + trace.
    public function test_la_rotation_d_ip_est_detectee(): void
    {
        config()->set('securite.seuil_rotation_ip', 2);
        $this->user('rotation@test.test');

        foreach (['198.51.100.1', '198.51.100.2'] as $ip) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post('/login', ['email' => 'rotation@test.test', 'mot_de_passe' => 'mauvais']);
        }

        $this->assertDatabaseHas('journal_securite', ['type' => 'rotation_ip', 'regle' => 'rotation_ip']);
    }

    // Résoudre le défi libère le compte et permet la connexion.
    public function test_le_defi_reussi_libere_le_compte(): void
    {
        $this->user('defi@test.test');

        for ($i = 0; $i < 6; $i++) {
            $this->from('/login')->post('/login', ['email' => 'defi@test.test', 'mot_de_passe' => 'mauvais']);
        }

        $defi = $this->app['session.store']->get('securite.defi');
        $this->assertIsArray($defi, 'Le défi doit être présent en session.');

        $this->post('/securite/defi', ['reponse' => (string) $defi['reponse']])
            ->assertRedirect();

        $this->post('/login', ['email' => 'defi@test.test', 'mot_de_passe' => 'bon-mot-de-passe'])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('journal_securite', ['type' => 'defi_reussi']);
    }

    // Une bonne réponse est obligatoire.
    public function test_une_mauvaise_reponse_ne_libere_pas_le_compte(): void
    {
        $this->user('mauvais-defi@test.test');

        for ($i = 0; $i < 6; $i++) {
            $this->from('/login')->post('/login', ['email' => 'mauvais-defi@test.test', 'mot_de_passe' => 'mauvais']);
        }

        $defi = $this->app['session.store']->get('securite.defi');
        $this->post('/securite/defi', ['reponse' => (string) ((int) $defi['reponse'] + 1)])
            ->assertSessionHas('defiErreur');

        $this->post('/login', ['email' => 'mauvais-defi@test.test', 'mot_de_passe' => 'bon-mot-de-passe'])
            ->assertStatus(429);
    }

    public function test_une_connexion_reussie_remet_le_compteur_a_zero(): void
    {
        $this->user('reset@test.test');

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => 'reset@test.test', 'mot_de_passe' => 'mauvais']);
        }

        $this->post('/login', ['email' => 'reset@test.test', 'mot_de_passe' => 'bon-mot-de-passe'])
            ->assertRedirect(route('dashboard'));

        // Après succès, 4 nouveaux échecs ne doivent pas encore déclencher le défi.
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => 'reset@test.test', 'mot_de_passe' => 'mauvais'])
                ->assertSessionHasErrors('mot_de_passe');
        }
    }
}
