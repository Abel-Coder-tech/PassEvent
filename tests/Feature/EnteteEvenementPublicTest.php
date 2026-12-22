<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\EvenementDate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnteteEvenementPublicTest extends TestCase
{
    use RefreshDatabase;

    private function evenement(array $heures, ?string $description): Evenement
    {
        $jour = now()->addWeek()->startOfDay();
        $evenement = Evenement::create(['user_id' => User::factory()->create(['role' => 'admin', 'statut' => 'actif'])->id, 'titre' => 'Vibes',
            'date_event' => $jour->copy()->setTimeFromTimeString($heures[0]), 'lieu' => 'Abomey', 'capacite' => 100,
            'statut' => 'publié', 'gratuit' => false, 'description' => $description]);
        $evenement->dates()->delete();
        foreach ($heures as $i => $heure) {
            EvenementDate::create(['evenement_id' => $evenement->id, 'ordre' => $i, 'date_debut' => $jour->copy()->addDays($i)->setTimeFromTimeString($heure)]);
        }

        return $evenement->fresh();
    }

    public function test_l_heure_s_affiche_sous_le_titre(): void
    {
        foreach ([[['20:00'], '20:00'], [['18:30', '18:30'], '18:30'], [['20:00', '09:00'], 'À partir de 09:00']] as [$heures, $attendu]) {
            $this->get(route('evenements.public.show', $this->evenement($heures, 'Texte')))->assertOk()
                ->assertSee('<i class="bi bi-clock"></i> '.$attendu.'</span>', false);
        }
    }

    public function test_une_entreprise_apparait_sous_son_nom_et_non_celui_du_representant(): void
    {
        $evenement = $this->evenement(['20:00'], 'Texte');
        $url = route('evenements.public.show', $evenement);
        $evenement->user->forceFill(['nom' => 'SEGBO Ghislaine', 'prenom' => null, 'type' => 'organisation',
            'type_detail' => 'entreprise', 'organisation' => 'Abomey Vibes'])->save();

        $page = $this->get($url)->assertOk()->assertDontSee('SEGBO Ghislaine')->assertSee('aria-hidden="true">AV</div>', false);
        $this->assertSame(2, substr_count($page->getContent(), '>Abomey Vibes</')); // carte et fenêtre de contact

        // Sans nom d'entreprise saisi, ou pour un particulier, le nom du compte reste affiché
        $evenement->user->forceFill(['organisation' => null])->save();
        $this->get($url)->assertSee('SEGBO Ghislaine');
        $evenement->user->forceFill(['type' => 'particulier', 'type_detail' => null, 'organisation' => 'Abomey Vibes'])->save();
        $this->get($url)->assertSee('SEGBO Ghislaine');
    }

    public function test_deux_autres_evenements_au_plus_dans_la_barre_laterale(): void
    {
        $evenement = $this->evenement(['20:00'], 'Texte');
        foreach (range(1, 3) as $i) {
            $this->evenement(['21:00'], null);
        }

        $html = $this->get(route('evenements.public.show', $evenement))->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'class="show-other-card"'));

        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $this->assertSame(2, (new \DOMXPath($dom))->query('//div[contains(@class,"show-event-sidebar")]//a[@class="show-other-card"]')->length);
    }

    public function test_l_affiche_encadree_n_apparait_qu_avec_une_image(): void
    {
        $evenement = $this->evenement(['20:00'], 'Texte');
        $url = route('evenements.public.show', $evenement);
        $this->get($url)->assertOk()->assertDontSee('<img class="show-affiche"', false);

        $evenement->forceFill(['image' => 'evenements/a.jpg'])->save();
        $this->get($url)->assertOk()->assertSee('<img class="show-affiche" src="'.asset('storage/evenements/a.jpg').'"', false);
    }

    public function test_la_description_n_apparait_que_si_elle_est_saisie(): void
    {
        $this->get(route('evenements.public.show', $this->evenement(['20:00'], 'Un beau festival')))->assertSee('id="show-desc"', false);

        foreach ([null, '', "  \n "] as $vide) {
            $this->get(route('evenements.public.show', $this->evenement(['20:00'], $vide)))->assertOk()
                ->assertDontSee('id="show-desc"', false)
                ->assertDontSee('<h5 class="show-card-title">Description</h5>', false)
                ->assertSee('Consultez les détails de cet événement');
        }
    }
}
