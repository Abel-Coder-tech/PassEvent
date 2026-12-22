<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnexionDeuxColonnesTest extends TestCase
{
    use RefreshDatabase;

    public function test_chaque_espace_a_sa_colonne_de_presentation(): void
    {
        foreach (['login' => ['auth-scan', 'Connectez-vous à votre espace'], 'inscriptions.organisateur' => ['auth-guichet', 'Inscrivez-vous et ouvrez votre billetterie'],
            'affiliate.login' => ['auth-comptoir', 'Suivez les achats faits avec vos liens'], 'affiliate.register' => ['auth-tickets', 'Inscrivez-vous comme affilié']] as $route => [$image, $texte]) {
            $page = $this->get(route($route))->assertOk()->assertSee('name="email"', false)->assertSee($texte);
            preg_match_all('#images/visuels/(auth-[a-z]+)\.webp#', $page->getContent(), $images);
            $this->assertSame($image, $images[1][0]);
            $this->assertCount(4, array_unique($images[1]));
            foreach ($images[1] as $nom) {
                $this->assertFileExists(public_path("images/visuels/$nom.webp"));
            }
            if (str_contains($route, 'login')) {
                $page->assertSeeInOrder(['Connexion</h1>', 'Nouveau sur PaxEvent ?', 'Créer un compte', 'En vous connectant'], false)
                    ->assertDontSee('class="auth-etapes"', false);
            } else {
                $page->assertSeeInOrder(['Inscription</h1>', 'aria-current="step"', 'Email</strong>', 'Vérification</strong>', 'Identité</strong>', 'Déjà un compte ?', 'Se connecter', 'En vous inscrivant'], false);
            }
            $page->assertSee(route('cgu'))->assertSee(route('confidentialite'));
        }
    }

    public function test_les_etapes_suivantes_avancent_dans_la_barre(): void
    {
        $etapeActive = fn ($page) => preg_match('#aria-current="step"[^>]*>\s*<span class="auth-pastille">(\d)#', $page->assertOk()->getContent(), $m) ? (int) $m[1] : 0;

        $this->assertSame(1, $etapeActive($this->get(route('inscriptions.organisateur'))));
        $this->assertSame(1, $etapeActive($this->get(route('affiliate.register'))));
        foreach (['auth.register.verify' => 2, 'affiliate.auth.verify' => 2, 'auth.register.step1' => 3, 'affiliate.auth.identity' => 3] as $vue => $numero) {
            \Illuminate\Support\Facades\Route::get('/essai-etape', fn () => view($vue, ['email' => 'a@b.test', 'otpSentAt' => time(), 'from_google' => false, 'fromGoogle' => false, 'nomGoogle' => '', 'data' => []]))
                ->name(str_starts_with($vue, 'affiliate') ? 'affiliate.register.essai' : 'inscriptions.essai')->middleware('web');
            $this->assertSame($numero, $etapeActive($this->get('/essai-etape')), $vue);
        }
    }

    public function test_un_mauvais_mot_de_passe_affiche_un_message_visible(): void
    {
        $user = \App\Models\User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
        $this->from(route('login'))->followingRedirects()->post(route('login.post'), ['email' => $user->email, 'mot_de_passe' => 'faux-mot-de-passe'])
            ->assertSee('<div class="invalid-feedback d-block">Mot de passe incorrect.', false);
    }
}
