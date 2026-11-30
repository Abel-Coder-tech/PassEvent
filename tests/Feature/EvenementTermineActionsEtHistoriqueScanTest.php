<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Evenement;
use App\Models\Log;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class EvenementTermineActionsEtHistoriqueScanTest extends TestCase
{
    use RefreshDatabase;

    private User $org;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
    }

    private function evenement(string $titre, $debut): Evenement
    {
        $e = Evenement::create(['user_id' => $this->org->id, 'titre' => $titre, 'date_event' => $debut,
            'lieu' => 'Cotonou', 'capacite' => 100, 'statut' => 'publié', 'gratuit' => true]);
        DB::table('evenement_dates')->where('evenement_id', $e->id)->delete();
        DB::table('evenement_dates')->insert(['evenement_id' => $e->id, 'date_debut' => $debut, 'ordre' => 0]);

        return $e;
    }

    public function test_un_evenement_termine_n_est_plus_propose_pour_les_actions(): void
    {
        $this->evenement('Concert à venir', now()->addWeek());
        $this->evenement('Concert en cours', now()->subHours(3));
        $this->evenement('Concert terminé', now()->subHours(13));

        $titres = Evenement::where('user_id', $this->org->id)->ouvertsAuxActions()->pluck('titre')->all();
        $this->assertEqualsCanonicalizing(['Concert à venir', 'Concert en cours'], $titres);

        $this->actingAs($this->org)->get(route('admin.agents.create'))
            ->assertOk()->assertSee('Concert en cours')->assertDontSee('Concert terminé');
        $this->actingAs($this->org)->get(route('scan.index'))
            ->assertOk()->assertSee('Concert à venir')->assertDontSee('data-titre="Concert terminé"', false);
    }

    public function test_l_historique_des_scans_est_pagine_et_filtrable_par_agent(): void
    {
        $termine = $this->evenement('Gala terminé', now()->subHours(20));
        $agentA = Agent::create(['nom' => 'Koffi', 'email' => 'k@test.local', 'password' => Hash::make('x'), 'evenement_id' => $termine->id, 'actif' => true, 'code_acces' => Hash::make('1234')]);
        $agentB = Agent::create(['nom' => 'Awa', 'email' => 'a@test.local', 'password' => Hash::make('x'), 'evenement_id' => $termine->id, 'actif' => true, 'code_acces' => Hash::make('1234')]);
        $ticket = Ticket::create(['evenement_id' => $termine->id, 'code_unique' => 'PAX-HIST01', 'qr_signature' => 's',
            'nom_acheteur' => 'Participant', 'email_acheteur' => 'p@test.local', 'montant' => 0, 'quantite' => 1,
            'statut_paiement' => 'payé', 'transaction_id' => 'GRATUIT-'.Str::random(16), 'date_achat' => now()]);
        foreach (range(1, 25) as $i) {
            Log::create(['ticket_id' => $ticket->id, 'agent_id' => $agentA->id, 'type_operation' => 'scan', 'details' => ['code' => 'PAX-HIST01', 'resultat' => 'valide']]);
        }
        foreach (range(1, 3) as $i) {
            Log::create(['ticket_id' => $ticket->id, 'agent_id' => $agentB->id, 'type_operation' => 'scan', 'details' => ['code' => 'PAX-HIST01', 'resultat' => 'deja_utilise']]);
        }

        // Événement terminé : historique toujours consultable, 20 par page
        $this->actingAs($this->org)->get(route('scan.index'))
            ->assertOk()->assertSee('Historique des scans')->assertSee('28 scans')->assertSee('Page 1 / 2');

        $this->actingAs($this->org)->get(route('scan.index', ['h_agent' => $agentB->id]))
            ->assertOk()->assertSee('3 scans')->assertDontSee('Page 1 / 2');

        $this->actingAs($this->org)->get(route('scan.index', ['h_resultat' => 'refuse']))
            ->assertOk()->assertSee('3 scans');
    }
}
