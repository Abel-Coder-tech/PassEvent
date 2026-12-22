<?php

namespace Tests\Feature;

use App\Mail\OtpEmail;
use App\Models\Affiliate;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

/**
 * Inscription et connexion affilié, sur le modèle des organisateurs :
 * email + code, ou Google.
 */
class InscriptionAffilieTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->softDeletes();
                $table->string('nom');
                $table->string('prenom')->nullable();
                $table->string('email')->unique();
                $table->string('telephone')->nullable();
                $table->string('mot_de_passe')->nullable();
                $table->string('role')->default('admin');
                $table->string('statut')->default('incomplet');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('email_verifications')) {
            Schema::create('email_verifications', function (Blueprint $table) {
                $table->id();
                $table->string('email');
                $table->string('code');
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('used_at')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('affiliates')) {
            Schema::create('affiliates', function (Blueprint $table) {
                $table->id();
                $table->string('nom');
                $table->string('prenom')->nullable();
                $table->string('email')->unique();
                $table->string('telephone')->nullable();
                $table->string('password');
                $table->string('code_parrainage')->unique();
                $table->boolean('actif')->default(true);
                $table->timestamp('email_verified_at')->nullable();
                $table->timestamp('dernier_acces')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }
    }

    private function simulerGoogle(string $email, string $nom = 'Awa Koffi'): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getEmail')->andReturn($email);
        $socialiteUser->shouldReceive('getName')->andReturn($nom);
        $socialiteUser->shouldReceive('getAvatar')->andReturn(null);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andReturn($socialiteUser);
        $factory = Mockery::mock(SocialiteFactory::class);
        $factory->shouldReceive('driver')->with('google')->andReturn($provider);
        $this->app->instance(SocialiteFactory::class, $factory);
    }

    public function test_les_pages_de_connexion_et_d_inscription_s_affichent(): void
    {
        $this->get(route('affiliate.login'))->assertOk()->assertSee('Accédez à votre espace affilié');
        $this->get(route('affiliate.register'))->assertOk()->assertSee('Devenez affilié')->assertSee('Recevoir mon code');
    }

    public function test_parcours_email_code_puis_identite_cree_le_compte(): void
    {
        Mail::fake();
        $this->post(route('affiliate.register.send-code'), ['email' => 'Awa@Example.com'])
            ->assertRedirect(route('affiliate.register.verify'));

        $code = null;
        Mail::assertSent(OtpEmail::class, function (OtpEmail $mail) use (&$code) {
            $code = $mail->code;

            return $mail->hasTo('awa@example.com');
        });

        // Identité inaccessible tant que le code n'est pas vérifié
        $this->get(route('affiliate.register.identity'))->assertRedirect(route('affiliate.register'));

        $this->post(route('affiliate.register.verify-code'), ['code' => $code])
            ->assertRedirect(route('affiliate.register.identity'));

        $this->post(route('affiliate.register.post'), [
            'prenom' => 'Awa', 'nom' => 'Koffi', 'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1',
        ])->assertRedirect(route('affiliate.dashboard'));

        $affilie = Affiliate::where('email', 'awa@example.com')->first();
        $this->assertNotNull($affilie);
        $this->assertTrue(Hash::check('motdepasse1', $affilie->password));
        $this->assertAuthenticatedAs($affilie, 'affiliate');
    }

    public function test_un_email_d_organisateur_est_refuse(): void
    {
        Mail::fake();
        User::create(['nom' => 'Orga', 'email' => 'orga@example.com', 'role' => 'admin', 'statut' => 'actif']);

        $this->post(route('affiliate.register.send-code'), ['email' => 'orga@example.com'])
            ->assertSessionHasErrors('email');
        Mail::assertNothingSent();
    }

    public function test_google_nouvel_affilie_va_a_l_identite_sans_mot_de_passe(): void
    {
        $this->simulerGoogle('google.affilie@example.com');

        $this->withSession(['google_cible' => 'affilie'])->get('/auth/google/callback')
            ->assertRedirect(route('affiliate.register.identity'));

        $this->get(route('affiliate.register.identity'))->assertOk()->assertDontSee('name="password"', false);

        $this->post(route('affiliate.register.post'), ['prenom' => 'Awa', 'nom' => 'Koffi'])
            ->assertRedirect(route('affiliate.dashboard'));

        $this->assertNotNull(Affiliate::where('email', 'google.affilie@example.com')->first());
        $this->assertNull(User::where('email', 'google.affilie@example.com')->first());
    }

    public function test_google_reconnecte_un_affilie_existant(): void
    {
        $affilie = Affiliate::create([
            'nom' => 'Koffi', 'prenom' => 'Awa', 'email' => 'awa@example.com',
            'password' => Hash::make('x'), 'code_parrainage' => 'AWA123', 'actif' => true,
        ]);
        $this->simulerGoogle('awa@example.com');

        $this->withSession(['google_cible' => 'affilie'])->get('/auth/google/callback')
            ->assertRedirect(route('affiliate.dashboard'));
        $this->assertAuthenticatedAs($affilie, 'affiliate');
    }
}
