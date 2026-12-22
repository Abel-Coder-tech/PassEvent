<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\LotPhysique;
use App\Models\Tarif;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Une demande peut porter sur plusieurs types de tickets, avec un visuel
 * par type ou un visuel unique partagé.
 */
class DemandeMultiTypesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
    }

    private function contexte(): array
    {
        $user = User::create([
            'nom' => 'Org multi',
            'email' => uniqid('multi-').'@paxevent.test',
            'mot_de_passe' => bcrypt('secret'),
            'role' => 'admin',
            'statut' => 'actif',
        ]);
        $evenement = Evenement::create([
            'user_id' => $user->id,
            'titre' => 'Concert multi',
            'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou',
            'capacite' => 800,
            'statut' => 'publié',
            'gratuit' => false,
        ]);
        $tarif = Tarif::create([
            'evenement_id' => $evenement->id,
            'nom' => 'Standard',
            'prix' => 5000,
            'quantite' => 800,
            'statut' => 'actif',
        ]);

        return [$user, $evenement, $tarif];
    }

    public function test_deux_types_avec_deux_visuels_distincts(): void
    {
        [$user, $evenement, $tarif] = $this->contexte();

        $this->actingAs($user)->post(route('demande-superadmin.store'), [
            'objet' => 'ticket_physique',
            'evenement_id' => $evenement->id,
            'quantites' => [$tarif->id => 10],
            'formats' => ['s1', 'v1'],
            'templates' => [
                's1' => UploadedFile::fake()->image('standard.png', 200, 100),
                'v1' => UploadedFile::fake()->image('vip.png', 200, 100),
            ],
            'avec_impression' => 0,
        ])->assertRedirect();

        $lots = LotPhysique::where('user_id', $user->id)->get();
        $this->assertCount(2, $lots);
        $this->assertEqualsCanonicalizing(['s1', 'v1'], $lots->pluck('format')->all());
        $this->assertNotSame($lots[0]->template_path, $lots[1]->template_path);
        $this->assertSame(3000.0, (float) $lots->sum('montant_commission')); // 3 % de 50 000 F × 2 types
    }

    public function test_un_visuel_unique_peut_etre_partage(): void
    {
        [$user, $evenement, $tarif] = $this->contexte();

        $this->actingAs($user)->post(route('demande-superadmin.store'), [
            'objet' => 'ticket_physique',
            'evenement_id' => $evenement->id,
            'quantites' => [$tarif->id => 5],
            'formats' => ['s1', 'v1'],
            'meme_image' => 1,
            'template_image' => UploadedFile::fake()->image('commun.png', 200, 100),
            'avec_impression' => 0,
        ])->assertRedirect();

        $lots = LotPhysique::where('user_id', $user->id)->get();
        $this->assertCount(2, $lots);
        $this->assertSame($lots[0]->template_path, $lots[1]->template_path);
    }

    public function test_sans_image_pour_un_type_la_demande_est_refusee(): void
    {
        [$user, $evenement, $tarif] = $this->contexte();

        $this->actingAs($user)->post(route('demande-superadmin.store'), [
            'objet' => 'ticket_physique',
            'evenement_id' => $evenement->id,
            'quantites' => [$tarif->id => 5],
            'formats' => ['s1', 'v1'],
            'templates' => [
                's1' => UploadedFile::fake()->image('standard.png', 200, 100),
            ],
        ])->assertSessionHasErrors('templates.v1');

        $this->assertSame(0, LotPhysique::count());
    }
}
