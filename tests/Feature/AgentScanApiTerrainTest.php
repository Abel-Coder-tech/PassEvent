<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Evenement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Conditions de terrain du scan via l'API mobile : PIN, désactivation, durée du jeton
class AgentScanApiTerrainTest extends TestCase
{
    use RefreshDatabase;

    private Evenement $evenement;

    protected function setUp(): void
    {
        parent::setUp();
        $org = User::factory()->create(['role' => 'admin', 'statut' => 'actif']);
        $this->evenement = Evenement::create(['user_id' => $org->id, 'titre' => 'Concert', 'date_event' => now()->subMinutes(30),
            'lieu' => 'Cotonou', 'capacite' => 100, 'statut' => 'publié', 'gratuit' => true]);
        DB::table('evenement_dates')->where('evenement_id', $this->evenement->id)->delete();
        DB::table('evenement_dates')->insert(['evenement_id' => $this->evenement->id, 'date_debut' => now()->subMinutes(30), 'ordre' => 0]);
    }

    private function agent(string $email, string $pin): Agent
    {
        return Agent::create(['nom' => 'Agent', 'email' => $email, 'password' => Hash::make('Secret@123'),
            'evenement_id' => $this->evenement->id, 'code_acces' => Hash::make($pin), 'actif' => true]);
    }

    // Chaque appel repart d'une authentification vierge (comme deux téléphones distincts)
    public function withToken(string $token, $type = 'Bearer')
    {
        $this->app['auth']->forgetGuards();

        return parent::withToken($token, $type);
    }

    private function connecter(string $email): string
    {
        $r = $this->postJson('/api/agent/login', ['email' => $email, 'password' => 'Secret@123'])->assertOk()->json();

        return $r['token'] ?? $r['access_token'];
    }

    public function test_un_agent_qui_se_trompe_de_pin_ne_bloque_pas_son_collegue_sur_le_meme_wifi(): void
    {
        $this->agent('a1@test.local', '1111');
        $this->agent('a2@test.local', '2222');
        $t1 = $this->connecter('a1@test.local');
        $t2 = $this->connecter('a2@test.local');

        foreach (range(1, 3) as $i) {
            $this->withToken($t1)->postJson('/api/agent/scan/pin', ['code_acces' => '0000'])->assertStatus(422);
        }
        $this->withToken($t1)->postJson('/api/agent/scan/pin', ['code_acces' => '1111'])->assertStatus(429);

        // Même IP, autre agent : non bloqué
        $this->withToken($t2)->postJson('/api/agent/scan/pin', ['code_acces' => '2222'])->assertOk();
    }

    public function test_un_agent_desactive_en_plein_service_est_bloque_immediatement(): void
    {
        $agent = $this->agent('a1@test.local', '1111');
        $scan = $this->withToken($this->connecter('a1@test.local'))
            ->postJson('/api/agent/scan/pin', ['code_acces' => '1111'])->assertOk()->json('scan_token');

        $this->withToken($scan)->postJson('/api/agent/scan/verify', ['code' => 'PAX-INCONNU'])->assertOk();

        $agent->update(['actif' => false]);

        $this->withToken($scan)->postJson('/api/agent/scan/verify', ['code' => 'PAX-INCONNU'])
            ->assertStatus(403)->assertJson(['message' => 'account_disabled']);
    }

    public function test_le_jeton_de_scan_couvre_toute_la_fenetre_de_scan(): void
    {
        $this->agent('a1@test.local', '1111');
        $expire = $this->withToken($this->connecter('a1@test.local'))
            ->postJson('/api/agent/scan/pin', ['code_acces' => '1111'])->assertOk()->json('expires_at');

        $this->assertTrue(\Illuminate\Support\Carbon::parse($expire)->gte(now()->addHours(Evenement::DUREE_SCAN_HEURES)->subMinute()));
    }

    public function test_l_historique_est_pagine_par_10_avec_filtres(): void
    {
        $agent = $this->agent('a1@test.local', '1111');
        $autre = $this->agent('a2@test.local', '2222');
        // 15 scans aujourd'hui (10 valides, 5 refusés), 8 hier, + 3 d'un autre agent
        foreach (range(1, 15) as $i) {
            $this->logScan($agent, $i <= 10 ? 'valide' : 'deja_utilise', now()->subMinutes($i));
        }
        foreach (range(1, 8) as $i) {
            $this->logScan($agent, 'valide', now()->subDay()->subMinutes($i));
        }
        foreach (range(1, 3) as $i) {
            $this->logScan($autre, 'valide', now());
        }
        $token = $this->connecter('a1@test.local');

        $p1 = $this->withToken($token)->getJson('/api/agent/scans')->assertOk();
        $p1->assertJson(['page' => 1, 'par_page' => 10, 'total' => 23, 'pages' => 3]);
        $this->assertCount(10, $p1->json('scans'));
        $this->assertSame([15, 8], array_column($p1->json('jours'), 'total'));

        $p3 = $this->withToken($token)->getJson('/api/agent/scans?page=3')->assertOk();
        $this->assertCount(3, $p3->json('scans'));

        $jour = now()->toDateString();
        $refuses = $this->withToken($token)->getJson("/api/agent/scans?jour={$jour}&filtre=invalid")->assertOk();
        $refuses->assertJson(['total' => 5, 'pages' => 1, 'resume' => ['total' => 15, 'valides' => 10, 'invalides' => 5]]);
    }

    private function logScan(Agent $agent, string $resultat, $quand): void
    {
        $log = \App\Models\Log::create([
            'agent_id' => $agent->id, 'type_operation' => 'scan',
            'details' => ['code' => 'PAX-'.\Illuminate\Support\Str::random(6), 'resultat' => $resultat],
        ]);
        $log->forceFill(['created_at' => $quand])->save();
    }

    public function test_apres_deconnexion_un_autre_telephone_se_connecte_tout_de_suite(): void
    {
        $this->agent('a1@test.local', '1111');
        $telephoneA = $this->connecter('a1@test.local');

        // Tant que le téléphone A est connecté : le téléphone B est refusé
        $this->postJson('/api/agent/login', ['email' => 'a1@test.local', 'password' => 'Secret@123'])
            ->assertStatus(409)->assertJson(['message' => 'deja_connecte']);

        // A se déconnecte : B se connecte immédiatement
        $this->withToken($telephoneA)->postJson('/api/agent/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/agent/login', ['email' => 'a1@test.local', 'password' => 'Secret@123'])->assertOk();
    }

    public function test_un_telephone_eteint_sans_deconnexion_libere_le_compte_apres_3_minutes(): void
    {
        $this->agent('a1@test.local', '1111');
        $telephoneA = $this->connecter('a1@test.local');

        // Téléphone éteint brusquement : A disparaît sans se déconnecter.
        // Juste avant les 3 minutes, le compte est encore réservé.
        $this->travel(2)->minutes();
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/agent/login', ['email' => 'a1@test.local', 'password' => 'Secret@123'])->assertStatus(409);

        $this->travel(2)->minutes();
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/agent/login', ['email' => 'a1@test.local', 'password' => 'Secret@123'])->assertOk();

        // L'ancien téléphone A ne peut plus rien faire
        $this->withToken($telephoneA)->getJson('/api/agent/me')->assertStatus(401);
    }

    public function test_le_telephone_connecte_garde_sa_place_meme_apres_une_longue_pause(): void
    {
        $this->agent('a1@test.local', '1111');
        $telephoneA = $this->connecter('a1@test.local');

        $this->travel(2)->hours();
        $this->withToken($telephoneA)->getJson('/api/agent/me')->assertOk();

        // Sa place est de nouveau réservée : un autre téléphone est refusé
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/agent/login', ['email' => 'a1@test.local', 'password' => 'Secret@123'])->assertStatus(409);
    }

    public function test_la_deconnexion_libere_le_compte_meme_evenement_termine(): void
    {
        $this->agent('a1@test.local', '1111');
        $telephoneA = $this->connecter('a1@test.local');
        $agent = Agent::where('email', 'a1@test.local')->first();

        $agent->update(['actif' => false]);
        $this->withToken($telephoneA)->postJson('/api/agent/logout')->assertOk();
        $this->assertNull($agent->fresh()->session_cle);
    }

    public function test_un_telephone_actif_garde_sa_place_grace_au_signal_de_presence(): void
    {
        $this->agent('a1@test.local', '1111');
        $telephoneA = $this->connecter('a1@test.local');

        // A est allumé : l'appli envoie son signal chaque minute pendant 10 min
        for ($i = 0; $i < 10; $i++) {
            $this->travel(1)->minutes();
            $this->app['auth']->forgetGuards();
            $this->withToken($telephoneA)->getJson('/api/agent/me')->assertOk();
        }

        // Quelqu'un d'autre, avec les mêmes identifiants, est refusé
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/agent/login', ['email' => 'a1@test.local', 'password' => 'Secret@123'])
            ->assertStatus(409)->assertJson(['message' => 'deja_connecte']);
    }

    public function test_agent_de_vente_deconnexion_puis_autre_telephone(): void
    {
        \App\Models\AgentVente::create(['nom' => 'Vendeur', 'email' => 'v1@test.local', 'password' => Hash::make('Secret@123'),
            'evenement_id' => $this->evenement->id, 'actif' => true]);
        $login = fn () => $this->postJson('/api/agent-vente/login', ['email' => 'v1@test.local', 'password' => 'Secret@123']);

        $telephoneA = $login()->assertOk()->json('token');
        $this->app['auth']->forgetGuards();
        $login()->assertStatus(409);

        $this->withToken($telephoneA)->postJson('/api/agent-vente/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $login()->assertOk();
    }

    public function test_apres_l_evenement_l_agent_de_scan_consulte_mais_ne_scanne_plus(): void
    {
        $this->agent('a1@test.local', '1111');
        $this->terminerEvenement();

        $token = $this->connecter('a1@test.local');
        $this->withToken($token)->getJson('/api/agent/me')->assertOk();
        $this->withToken($token)->getJson('/api/agent/dashboard')->assertOk()->assertJson(['scan_disponible' => false]);
        $this->withToken($token)->getJson('/api/agent/scans')->assertOk();

        $this->withToken($token)->postJson('/api/agent/scan/pin', ['code_acces' => '1111'])
            ->assertStatus(403)->assertJson(['message' => 'event_ended']);
        $this->withToken($token)->postJson('/api/agent/logout')->assertOk();
    }

    public function test_apres_l_evenement_l_agent_de_vente_consulte_mais_ne_vend_plus(): void
    {
        $vendeur = \App\Models\AgentVente::create(['nom' => 'Vendeur', 'email' => 'v1@test.local', 'password' => Hash::make('Secret@123'),
            'evenement_id' => $this->evenement->id, 'actif' => true]);
        $billet = \App\Models\Ticket::create([
            'evenement_id' => $this->evenement->id, 'agent_vente_id' => $vendeur->id, 'code_unique' => 'PAX-VEND01',
            'qr_signature' => 'sig', 'nom_acheteur' => 'Awa', 'email_acheteur' => 'awa@test.local', 'montant' => 0,
            'quantite' => 1, 'statut_paiement' => 'payé', 'transaction_id' => 'AGENT-TEST000001', 'date_achat' => now(),
        ]);
        $this->terminerEvenement();

        $token = $this->postJson('/api/agent-vente/login', ['email' => 'v1@test.local', 'password' => 'Secret@123'])->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/agent-vente/me')->assertOk();
        $this->withToken($token)->getJson('/api/agent-vente/dashboard')->assertOk();
        $this->withToken($token)->getJson('/api/agent-vente/sales')->assertOk();

        foreach (['/api/agent-vente/sales', '/api/agent-vente/sales/promo', "/api/agent-vente/sales/{$billet->id}/resend", "/api/agent-vente/sales/{$billet->id}/cancel", "/api/agent-vente/sales/{$billet->id}/payment"] as $action) {
            $this->withToken($token)->postJson($action, [])->assertStatus(403)->assertJson(['message' => 'event_ended']);
        }
        $this->withToken($token)->getJson("/api/agent-vente/sales/{$billet->id}/pdf")->assertStatus(403);
        $this->withToken($token)->getJson("/api/agent-vente/sales/{$billet->id}")->assertOk();
    }

    private function terminerEvenement(): void
    {
        $debut = now()->subHours(\App\Models\Evenement::DUREE_VENTE_APRES_DEBUT_HEURES + 1);
        $this->evenement->update(['date_event' => $debut]);
        DB::table('evenement_dates')->where('evenement_id', $this->evenement->id)->update(['date_debut' => $debut]);
    }
}
