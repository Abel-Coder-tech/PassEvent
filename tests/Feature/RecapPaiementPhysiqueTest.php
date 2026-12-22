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
 * La page de paiement des tickets physiques : récap avec image en haut,
 * texte réduit, plus de barre d'étapes horizontale.
 */
class RecapPaiementPhysiqueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_le_recap_affiche_l_image_en_haut_sans_barre_detapes(): void
    {
        Storage::fake('public');
        $fichier = UploadedFile::fake()->image('template.png', 300, 120);
        $chemin = $fichier->storeAs('lot-templates', 'test.png', 'public');

        $user = User::create([
            'nom' => 'Org paiement',
            'email' => uniqid('paie-').'@paxevent.test',
            'mot_de_passe' => bcrypt('secret'),
            'role' => 'admin',
            'statut' => 'actif',
        ]);
        $evenement = Evenement::create([
            'user_id' => $user->id,
            'titre' => 'Concert paiement',
            'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou',
            'capacite' => 200,
            'statut' => 'publié',
            'gratuit' => false,
        ]);
        $tarif = Tarif::create([
            'evenement_id' => $evenement->id,
            'nom' => 'Standard',
            'prix' => 5000,
            'quantite' => 200,
            'statut' => 'actif',
        ]);

        $this->actingAs($user)->post(route('admin.lots-physiques.commander'), [
            'evenement_id' => $evenement->id,
            'quantites' => [$tarif->id => 4],
        ])->assertRedirect();

        $lot = LotPhysique::where('user_id', $user->id)->firstOrFail();
        $lot->update(['template_path' => $chemin]);

        $this->actingAs($user)->get(route('admin.lots-physiques.checkout', $lot->reference_paiement))
            ->assertOk()
            ->assertSee('Récapitulatif')
            ->assertSee('Quantités')
            ->assertSee('Concert paiement')
            ->assertSee('Payer')
            ->assertSee($lot->template_url, false)
            ->assertDontSee('steps-bar', false)
            ->assertDontSee('Vérifiez le récapitulatif, puis cliquez', false);
    }
}
