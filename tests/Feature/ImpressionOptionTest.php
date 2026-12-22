<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\LotPhysique;
use App\Models\Tarif;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * L'impression est une option : décochée par défaut, elle n'est facturée que
 * si l'organisateur la demande explicitement.
 */
class ImpressionOptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function commander(array $extra = []): LotPhysique
    {
        $user = User::create([
            'nom' => 'Org impression',
            'email' => uniqid('imp-').'@paxevent.test',
            'mot_de_passe' => bcrypt('secret'),
            'role' => 'admin',
            'statut' => 'actif',
        ]);

        $evenement = Evenement::create([
            'user_id' => $user->id,
            'titre' => 'Concert impression',
            'date_event' => now()->addWeek(),
            'lieu' => 'Cotonou',
            'capacite' => 500,
            'statut' => 'publié',
            'gratuit' => false,
        ]);
        $tarif = Tarif::create([
            'evenement_id' => $evenement->id,
            'nom' => 'Standard',
            'prix' => 5000,
            'quantite' => 500,
            'statut' => 'actif',
        ]);

        $this->actingAs($user)->post(route('admin.lots-physiques.commander'), array_merge([
            'evenement_id' => $evenement->id,
            'quantites' => [$tarif->id => 16],
        ], $extra))->assertRedirect();

        return LotPhysique::where('user_id', $user->id)->firstOrFail();
    }

    public function test_sans_impression_aucun_frais_d_impression(): void
    {
        $lot = $this->commander();

        $this->assertSame(0.0, (float) $lot->montant_impression);
        $this->assertSame(2400.0, (float) $lot->montant_commission); // 3 % de 80 000 F (moins de 500 billets)
    }

    public function test_la_generation_en_autonomie_ne_facture_jamais_l_impression(): void
    {
        // Même si le champ est envoyé, la génération en autonomie n'imprime rien :
        // l'organisateur télécharge et imprime ses planches lui-même.
        $lot = $this->commander(['avec_impression' => 1]);

        $this->assertSame(0.0, (float) $lot->montant_impression);
        $this->assertSame(2400.0, (float) $lot->montant_commission); // 3 % (moins de 500 billets)
    }
}
