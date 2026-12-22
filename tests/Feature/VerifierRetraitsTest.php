<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerifierRetraitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_retraits_superieurs_au_montant_du_sont_signales_sans_rien_modifier(): void
    {
        // Ancien régime à 5 % : 9 500 F dus sur 10 000 F
        $correct = $this->organisateur([['payé', 9500]]);
        $trop = $this->organisateur([['payé', 10000]]);
        $ouvert = $this->organisateur([['payé', 9000], ['en_attente', 1000]]);
        $avant = Withdrawal::orderBy('id')->get()->toJson();

        $this->artisan('retraits:verifier')
            ->expectsTable(['Organisateur', 'Dû au total', 'Déjà payé', 'Demandes ouvertes', 'Trop versé', 'Demandes non couvertes'], [
                [$trop->id, '9 500', '10 000', '0', '500', '0'],
                [$ouvert->id, '9 500', '9 000', '1 000', '0', '500'],
            ])
            ->expectsOutputToContain('3 organisateur(s) vérifié(s). Trop versé : 500 F. Demandes ouvertes non couvertes : 500 F.')
            ->assertSuccessful();

        $this->assertSame($avant, Withdrawal::orderBy('id')->get()->toJson());
    }

    private function organisateur(array $retraits): User
    {
        $user = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
        $evenement = Evenement::create(['user_id' => $user->id, 'titre' => 'Gala', 'date_event' => now()->addWeek(), 'lieu' => 'Cotonou',
            'capacite' => 100, 'statut' => 'publié', 'gratuit' => false, 'commission_pourcentage' => 5]);
        $evenement->forceFill(['commission_nouvelle_regle' => false])->save();
        Ticket::forceCreate(['evenement_id' => $evenement->id, 'montant' => 10000, 'quantite' => 1, 'statut_paiement' => 'payé',
            'methode_paiement' => 'mtn', 'code_unique' => Str::random(12), 'qr_signature' => 'x', 'email_acheteur' => 'a@test.test', 'date_achat' => now()]);
        foreach ($retraits as [$statut, $montant]) {
            Withdrawal::create(['user_id' => $user->id, 'montant' => $montant, 'nom' => 'O', 'mobile' => '01', 'reseau' => 'mtn', 'status' => $statut]);
        }

        return $user;
    }
}
