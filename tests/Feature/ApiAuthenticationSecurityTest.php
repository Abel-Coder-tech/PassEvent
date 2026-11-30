<?php

namespace Tests\Feature;

use App\Jobs\SendTicketEmailJob;
use App\Models\Agent;
use App\Models\AgentVente;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApiAuthenticationSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTables();
        RateLimiter::clear('login-ip:127.0.0.1');
    }

    public function test_jwt_shaped_bearer_tokens_are_rejected_on_every_protected_api_route(): void
    {
        $routes = $this->protectedApiRoutes();
        $this->assertNotEmpty($routes);

        foreach ($this->forgedTokens() as $scenario => $token) {
            foreach ($routes as [$method, $uri]) {
                $response = $this->call($method, $uri, [], [], [], [
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_AUTHORIZATION' => 'Bearer '.$token,
                ]);

                $this->assertContains(
                    $response->getStatusCode(),
                    [401, 403],
                    "{$scenario} must not authenticate on {$method} {$uri}."
                );
            }
        }
    }

    public function test_missing_bearer_tokens_are_rejected_on_every_protected_api_route(): void
    {
        $routes = $this->protectedApiRoutes();
        $this->assertNotEmpty($routes);

        foreach ($routes as [$method, $uri]) {
            $response = $this->call($method, $uri, [], [], [], [
                'HTTP_ACCEPT' => 'application/json',
            ]);

            $this->assertContains(
                $response->getStatusCode(),
                [401, 403],
                "A missing token must not authenticate on {$method} {$uri}."
            );
        }
    }

    public function test_agent_login_has_a_combined_account_and_ip_limit_and_uniform_credentials_errors(): void
    {
        DB::table('agents')->insert([
            'nom' => 'Agent',
            'email' => 'known@example.test',
            'password' => bcrypt('correct-password'),
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $unknown = $this->postJson('/api/agent/login', [
            'email' => 'unknown@example.test',
            'password' => 'wrong-password',
        ]);
        $wrongPassword = $this->postJson('/api/agent/login', [
            'email' => 'known@example.test',
            'password' => 'wrong-password',
        ]);

        $unknown->assertUnauthorized();
        $wrongPassword->assertUnauthorized();
        $this->assertSame($unknown->json(), $wrongPassword->json());

        // 5 essais par compte et par minute (la limite par IP, plus large,
        // laisse se connecter toute une équipe derrière le même wifi)
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson('/api/agent/login', [
                'email' => 'known@example.test',
                'password' => 'wrong-password',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/agent/login', [
            'email' => 'known@example.test',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_trop_d_echecs_bloquent_la_connexion_quinze_minutes(): void
    {
        DB::table('agents')->insert([
            'nom' => 'Agent', 'email' => 'bloque@example.test', 'password' => bcrypt('bon-mot-de-passe'),
            'actif' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        RateLimiter::clear('connexion-verrou-ip:127.0.0.1');
        Carbon::setTestNow(now());

        // 5 échecs espacés (le limiteur à la minute ne gêne pas) puis blocage.
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/agent/login', ['email' => 'bloque@example.test', 'password' => 'faux'])->assertUnauthorized();
            Carbon::setTestNow(now()->addSeconds(61));
        }

        // Même avec le bon mot de passe, l'accès reste bloqué.
        $this->postJson('/api/agent/login', ['email' => 'bloque@example.test', 'password' => 'bon-mot-de-passe'])
            ->assertStatus(429)->assertJsonPath('message', 'too_many_attempts')->assertHeader('Retry-After');

        // Après la durée de blocage, la connexion est de nouveau possible.
        Carbon::setTestNow(now()->addMinutes(16));
        $this->postJson('/api/agent/login', ['email' => 'bloque@example.test', 'password' => 'bon-mot-de-passe'])->assertOk();
    }

    public function test_pin_est_hache_et_limite_par_ip_sans_bloquer_le_compte(): void
    {
        $this->insertEvent(90);
        $agentId = DB::table('agents')->insertGetId([
            'nom' => 'Agent PIN',
            'email' => 'pin@example.test',
            'password' => bcrypt('test-password'),
            'evenement_id' => 90,
            'code_acces' => Hash::make('1234'),
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $jeton = Agent::findOrFail($agentId)->createToken('agent', ['agent:read'])->plainTextToken;

        $ipBloquee = '198.51.100.10';
        $autreIp = '203.0.113.20';
        RateLimiter::clear('agent-pin:ip:'.$ipBloquee);
        RateLimiter::clear('agent-pin:ip:'.$autreIp);

        for ($i = 0; $i < 3; $i++) {
            $this->withToken($jeton)
                ->withServerVariables(['REMOTE_ADDR' => $ipBloquee])
                ->postJson('/api/agent/scan/pin', ['code_acces' => '9999'])
                ->assertStatus(422)
                ->assertJsonPath('code', 'pin_invalid');
        }

        $this->withToken($jeton)
            ->withServerVariables(['REMOTE_ADDR' => $ipBloquee])
            ->postJson('/api/agent/scan/pin', ['code_acces' => '1234'])
            ->assertStatus(429)
            ->assertJsonPath('code', 'pin_throttled')
            ->assertHeader('Retry-After');

        // Le compte reste utilisable depuis une autre adresse IP.
        $this->withToken($jeton)
            ->withServerVariables(['REMOTE_ADDR' => $autreIp])
            ->postJson('/api/agent/scan/pin', ['code_acces' => '1234'])
            ->assertOk()
            ->assertJsonStructure(['scan_token']);

        $this->assertNotSame('1234', DB::table('agents')->where('id', $agentId)->value('code_acces'));
        $this->assertSame(0, DB::table('agents')->where('id', $agentId)->value('tentatives_code'));
    }

    public function test_agent_login_issues_a_token_that_expires_after_fourteen_days(): void
    {
        DB::table('agents')->insert([
            'nom' => 'Agent',
            'email' => 'token-expiry@example.test',
            'password' => bcrypt('correct-password'),
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/agent/login', [
            'email' => 'token-expiry@example.test',
            'password' => 'correct-password',
        ])->assertOk();

        $expiresAt = DB::table('personal_access_tokens')->value('expires_at');
        $this->assertNotNull($expiresAt);
        $this->assertEqualsWithDelta(
            14 * 24 * 60,
            now()->diffInMinutes(\Illuminate\Support\Carbon::parse($expiresAt)),
            1
        );
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_agent_vente_cannot_access_another_agents_ticket_actions(): void
    {
        $this->insertEvent(1);
        $this->insertEvent(2);
        $owner = $this->createSalesAgent(1, 'owner@example.test');
        $otherAgent = $this->createSalesAgent(2, 'other@example.test');
        $ticketId = DB::table('ticket')->insertGetId([
            'evenement_id' => 1,
            'agent_vente_id' => $owner->id,
            'code_unique' => 'PAX-OWNER',
            'statut_paiement' => 'en_attente',
            'annule' => false,
            'date_achat' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $token = $otherAgent->createToken(
            'security-test',
            ['agent_vente:read', 'agent_vente:sell']
        )->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];

        $this->withHeaders($headers)->getJson("/api/agent-vente/sales/{$ticketId}")->assertForbidden();
        $this->withHeaders($headers)->get("/api/agent-vente/sales/{$ticketId}/pdf")->assertForbidden();
        $this->withHeaders($headers)->postJson("/api/agent-vente/sales/{$ticketId}/payment")->assertForbidden();
        $this->withHeaders($headers)->postJson("/api/agent-vente/sales/{$ticketId}/confirm", [
            'transaction_id' => 'forged-transaction',
        ])->assertForbidden();
        $this->withHeaders($headers)->postJson("/api/agent-vente/sales/{$ticketId}/sync")->assertForbidden();
        $this->withHeaders($headers)->postJson("/api/agent-vente/sales/{$ticketId}/resend")->assertForbidden();
        $this->withHeaders($headers)->postJson("/api/agent-vente/sales/{$ticketId}/cancel")->assertForbidden();
    }

    public function test_agent_vente_cannot_mark_another_agents_notification_read(): void
    {
        $this->insertEvent(1);
        $this->insertEvent(2);
        $owner = $this->createSalesAgent(1, 'notification-owner@example.test');
        $otherAgent = $this->createSalesAgent(2, 'notification-other@example.test');
        $notificationId = DB::table('agent_vente_notifications')->insertGetId([
            'agent_vente_id' => $owner->id,
            'evenement_id' => 1,
            'titre' => 'Private notification',
            'message' => 'Private message',
            'type' => 'info',
            'destinataire_type' => 'agent',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $token = $otherAgent->createToken('security-test', ['agent_vente:read'])->plainTextToken;

        $this->withToken($token)
            ->postJson("/api/agent-vente/notifications/{$notificationId}/read")
            ->assertNotFound();

        $this->assertNull(DB::table('agent_vente_notifications')->where('id', $notificationId)->value('lu_at'));
    }

    public function test_un_token_d_un_autre_type_de_compte_ne_peut_pas_acceder_a_l_api_scan(): void
    {
        $this->insertEvent(1);
        $vendeur = $this->createSalesAgent(1, 'vente-token@example.test');
        $organisateurId = DB::table('users')->insertGetId([
            'nom' => 'Organisateur',
            'prenom' => 'Test',
            'email' => 'organisateur-token@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'admin',
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $jetons = [
            'agent de vente' => $vendeur->createToken('foreign', ['agent:read', 'agent:scan'])->plainTextToken,
            'organisateur' => User::findOrFail($organisateurId)->createToken('foreign', ['agent:read', 'agent:scan'])->plainTextToken,
        ];

        foreach ($jetons as $type => $jeton) {
            foreach (['/api/agent/me', '/api/agent/dashboard'] as $uri) {
                $this->withToken($jeton)->getJson($uri)
                    ->assertUnauthorized("Un token {$type} ne doit pas ouvrir {$uri}.");
            }

            $this->withToken($jeton)
                ->postJson('/api/agent/scan/pin', ['code_acces' => '1234'])
                ->assertUnauthorized();
        }
    }

    public function test_renvoi_de_billet_ignore_un_destinataire_modifie_dans_le_lien(): void
    {
        Queue::fake();
        $this->insertEvent(1);
        $agent = $this->createSalesAgent(1, 'resend@example.test');
        $ticketId = DB::table('ticket')->insertGetId([
            'evenement_id' => 1,
            'agent_vente_id' => $agent->id,
            'code_unique' => 'PAX-RESEND',
            'statut_paiement' => 'payé',
            'email_acheteur' => 'acheteur@example.test',
            'annule' => false,
            'date_achat' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $jeton = $agent->createToken('security-test', ['agent_vente:read', 'agent_vente:sell'])->plainTextToken;

        $this->withToken($jeton)
            ->postJson(
                "/api/agent-vente/sales/{$ticketId}/resend?email=attaquant-url@example.test&destinataire=attaquant-url@example.test",
                ['email' => 'attaquant-corps@example.test', 'destinataire' => 'attaquant-corps@example.test']
            )
            ->assertOk();

        // Le destinataire est lu sur le billet, jamais dans l'URL ni dans le
        // corps : modifier la requête ne peut pas détourner l'envoi.
        Queue::assertPushed(SendTicketEmailJob::class, fn ($job) => $job->toEmail === 'acheteur@example.test');
        Queue::assertNotPushed(SendTicketEmailJob::class, fn ($job) => $job->toEmail === 'attaquant-url@example.test');
        Queue::assertNotPushed(SendTicketEmailJob::class, fn ($job) => $job->toEmail === 'attaquant-corps@example.test');
    }

    public function test_un_token_d_un_autre_type_de_compte_ne_peut_pas_acceder_a_l_api_vente(): void
    {
        $this->insertEvent(1);
        $scanAgentId = DB::table('agents')->insertGetId([
            'nom' => 'Scan',
            'email' => 'scan-token@example.test',
            'password' => bcrypt('test-password'),
            'evenement_id' => 1,
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $organisateurId = DB::table('users')->insertGetId([
            'nom' => 'Organisateur',
            'prenom' => 'Vente',
            'email' => 'organisateur-vente-token@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'admin',
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $jetons = [
            'agent de scan' => Agent::findOrFail($scanAgentId)->createToken('foreign', ['agent_vente:read', 'agent_vente:sell'])->plainTextToken,
            'organisateur' => User::findOrFail($organisateurId)->createToken('foreign', ['agent_vente:read', 'agent_vente:sell'])->plainTextToken,
        ];

        foreach ($jetons as $type => $jeton) {
            foreach (['/api/agent-vente/me', '/api/agent-vente/dashboard'] as $uri) {
                $this->withToken($jeton)->getJson($uri)
                    ->assertUnauthorized("Un token {$type} ne doit pas ouvrir {$uri}.");
            }

            $this->withToken($jeton)
                ->postJson('/api/agent-vente/sales', [])
                ->assertUnauthorized();
        }
    }

    public function test_scan_agent_cannot_scan_a_ticket_from_another_event(): void
    {
        $this->insertEvent(1);
        $this->insertEvent(2);
        $agentId = DB::table('agents')->insertGetId([
            'nom' => 'Scan agent',
            'email' => 'scan-agent@example.test',
            'password' => bcrypt('test-password'),
            'evenement_id' => 1,
            'code_acces' => '1234',
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('ticket')->insert([
            'evenement_id' => 2,
            'code_unique' => 'PAX-OTHER-EVENT',
            'statut_paiement' => 'payé',
            'annule' => false,
            'date_achat' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $agent = Agent::findOrFail($agentId);
        $token = $agent->createToken('scan-test', ['agent:scan'])->plainTextToken;

        $this->withToken($token)->postJson('/api/agent/scan/verify', [
            'code' => 'PAX-OTHER-EVENT',
        ])->assertOk()
            ->assertJsonPath('resultat', 'invalide')
            ->assertJsonPath('ticket', null);
    }

    public function test_sanctum_does_not_read_tokens_from_query_parameters(): void
    {
        $id = DB::table('agents')->insertGetId([
            'nom' => 'Agent',
            'email' => 'query-token@example.test',
            'password' => bcrypt('test-password'),
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $agent = Agent::findOrFail($id);
        $token = $agent->createToken('query-test', ['agent:read'])->plainTextToken;

        $this->getJson('/api/agent/me?token='.urlencode($token))->assertUnauthorized();
    }

    public function test_personal_access_tokens_expire_after_fourteen_days(): void
    {
        $this->assertSame(14 * 24 * 60, config('sanctum.expiration'));
    }

    public function test_expired_personal_access_token_is_rejected(): void
    {
        $id = DB::table('agents')->insertGetId([
            'nom' => 'Agent',
            'email' => 'expired@example.test',
            'password' => bcrypt('test-password'),
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $agent = Agent::findOrFail($id);
        $token = $agent->createToken('expired-test', ['agent:read'])->plainTextToken;
        DB::table('personal_access_tokens')
            ->where('tokenable_type', Agent::class)
            ->where('tokenable_id', $agent->id)
            ->update([
                'created_at' => now()->subDays(15),
                'expires_at' => null,
            ]);

        $this->withToken($token)->getJson('/api/agent/me')->assertUnauthorized();
    }

    public function test_logout_all_revokes_every_agent_token(): void
    {
        $id = DB::table('agents')->insertGetId([
            'nom' => 'Agent',
            'email' => 'logout-all@example.test',
            'password' => bcrypt('test-password'),
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $agent = Agent::findOrFail($id);
        $token = $agent->createToken('current-device', ['agent:read'])->plainTextToken;
        $agent->createToken('other-device', ['agent:read']);

        $this->withToken($token)
            ->postJson('/api/agent/logout-all')
            ->assertOk()
            ->assertJsonPath('message', 'logged_out_all');

        $this->assertSame(0, $agent->tokens()->count());
    }

    public function test_logout_all_revokes_every_sales_agent_token(): void
    {
        $this->insertEvent(1);
        $agent = $this->createSalesAgent(1, 'sales-logout-all@example.test');
        $token = $agent->createToken('current-device', ['agent_vente:read'])->plainTextToken;
        $agent->createToken('other-device', ['agent_vente:read']);

        $this->withToken($token)
            ->postJson('/api/agent-vente/logout-all')
            ->assertOk()
            ->assertJsonPath('message', 'logged_out_all');

        $this->assertSame(0, $agent->tokens()->count());
    }

    public function test_sales_token_refresh_keeps_the_session_cap(): void
    {
        Carbon::setTestNow('2026-11-10 10:00:00');

        config([
            'sanctum.expiration' => 20160,
            'sanctum.absolute_expiration' => 60,
        ]);

        $this->insertEvent(1);
        $this->createSalesAgent(1, 'absolute-session@example.test');

        $login = $this->postJson('/api/agent-vente/login', [
            'email' => 'absolute-session@example.test',
            'password' => 'test-password',
        ])->assertOk();

        Carbon::setTestNow('2026-11-10 10:30:00');

        $refresh = $this->withToken($login->json('token'))
            ->postJson('/api/agent-vente/refresh-token')
            ->assertOk();

        // Le token glissant est plafonné à la fin absolue de session : 11h00.
        $this->assertTrue(
            Carbon::parse($refresh->json('expires_at'))->equalTo(Carbon::parse('2026-11-10 11:00:00')),
            'Le token rafraîchi ne doit pas dépasser la fin absolue de session.'
        );
        $this->assertTrue(
            Carbon::parse($refresh->json('absolute_expires_at'))->equalTo(Carbon::parse('2026-11-10 11:00:00'))
        );

        // Le nouveau token conserve le début de session d'origine.
        $abilities = DB::table('personal_access_tokens')
            ->where('name', 'agent-vente-app')
            ->value('abilities');

        $this->assertStringContainsString('session_started_at:2026-11-10T10:00:00+01:00', $abilities);
    }

    public function test_expired_absolute_session_is_rejected_and_revoked(): void
    {
        Carbon::setTestNow('2026-11-10 11:00:01');

        config([
            'sanctum.expiration' => 20160,
            'sanctum.absolute_expiration' => 60,
        ]);

        $this->insertEvent(1);
        $agent = $this->createSalesAgent(1, 'expired-session@example.test');

        // Token encore valide (expires_at 12h00) mais session ouverte à 10h00 :
        // la limite absolue (11h00) est dépassée.
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => AgentVente::class,
            'tokenable_id' => $agent->id,
            'name' => 'agent-vente-app',
            'token' => hash('sha256', 'plain-absolute-token'),
            'abilities' => json_encode([
                'agent_vente:read',
                'agent_vente:sell',
                'session_started_at:2026-11-10T10:00:00+01:00',
            ]),
            'expires_at' => '2026-11-10 12:00:00',
            'created_at' => '2026-11-10 10:00:00',
            'updated_at' => '2026-11-10 10:00:00',
        ]);

        $this->withToken('plain-absolute-token')
            ->postJson('/api/agent-vente/refresh-token')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'session_expired');

        $this->assertSame(0, DB::table('personal_access_tokens')->where('name', 'agent-vente-app')->count());
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function protectedApiRoutes(): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/')) {
                continue;
            }

            if (! in_array('auth:sanctum', $route->gatherMiddleware(), true)) {
                continue;
            }

            $uri = '/'.preg_replace('/\{[^}]+\??\}/', '1', $route->uri());
            foreach ($route->methods() as $method) {
                if (in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                    $routes[$method.' '.$uri] = [$method, $uri];
                }
            }
        }

        return array_values($routes);
    }

    /**
     * @return array<string, string>
     */
    private function forgedTokens(): array
    {
        $payload = $this->base64UrlEncode(json_encode([
            'sub' => '1',
            'iss' => config('app.url'),
            'aud' => 'paxevent-api',
            'iat' => time(),
            'nbf' => time() - 1,
            'exp' => time() + 300,
        ], JSON_THROW_ON_ERROR));

        $tokens = [];
        foreach (['none', 'None', 'NONE'] as $algorithm) {
            $header = $this->base64UrlEncode(json_encode([
                'alg' => $algorithm,
                'typ' => 'JWT',
            ], JSON_THROW_ON_ERROR));
            $tokens['alg_'.$algorithm] = $header.'.'.$payload.'.';
        }

        $header = $this->base64UrlEncode(json_encode([
            'alg' => 'HS256',
            'typ' => 'JWT',
        ], JSON_THROW_ON_ERROR));
        $tokens['empty_signature'] = $header.'.'.$payload.'.';
        $publicKey = "-----BEGIN PUBLIC KEY-----\nTest-only public key material\n-----END PUBLIC KEY-----";
        $signature = $this->base64UrlEncode(hash_hmac('sha256', $header.'.'.$payload, $publicKey, true));
        $tokens['hs256_with_public_key_material'] = $header.'.'.$payload.'.'.$signature;

        $header = $this->base64UrlEncode(json_encode([
            'alg' => 'HS256',
            'typ' => 'JWT',
            'kid' => '../../untrusted-key',
            'jku' => 'https://invalid.example/jwks.json',
            'x5u' => 'https://invalid.example/certificate.pem',
            'jwk' => ['kty' => 'oct', 'k' => $this->base64UrlEncode('attacker-key')],
        ], JSON_THROW_ON_ERROR));
        $signature = $this->base64UrlEncode(hash_hmac('sha256', $header.'.'.$payload, 'attacker-key', true));
        $tokens['injected_key_headers'] = $header.'.'.$payload.'.'.$signature;

        return $tokens;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function createSalesAgent(int $eventId, string $email): AgentVente
    {
        $id = DB::table('agents_vente')->insertGetId([
            'nom' => 'Agent',
            'email' => $email,
            'password' => bcrypt('test-password'),
            'evenement_id' => $eventId,
            'code_vente' => '123456',
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return AgentVente::findOrFail($id);
    }

    private function insertEvent(int $id): void
    {
        DB::table('evenement')->insert([
            'id' => $id,
            'titre' => 'Test event '.$id,
            'slug' => 'test-event-'.$id,
            'statut' => 'publie',
            'date_event' => now()->addDays(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createTables(): void
    {
        if (! Schema::hasTable('personal_access_tokens')) {
            Schema::create('personal_access_tokens', function (Blueprint $table) {
                $table->id();
                $table->morphs('tokenable');
                $table->text('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('nom')->nullable();
                $table->string('prenom')->nullable();
                $table->string('email')->unique();
                $table->string('password');
                $table->string('role')->nullable();
                $table->boolean('actif')->default(true);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('agents')) {
            Schema::create('agents', function (Blueprint $table) {
                $table->id();
                $table->string('nom');
                $table->string('email')->unique();
                $table->string('password');
                $table->unsignedBigInteger('evenement_id')->nullable();
                $table->string('code_acces')->nullable();
                $table->boolean('actif')->default(true);
                $table->unsignedInteger('tentatives_code')->default(0);
                $table->timestamp('bloque_jusqua')->nullable();
                $table->timestamp('dernier_acces')->nullable();
                $table->string('session_cle', 64)->nullable();
                $table->timestamp('session_expire_le')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('agents_vente')) {
            Schema::create('agents_vente', function (Blueprint $table) {
                $table->id();
                $table->string('nom');
                $table->string('email')->unique();
                $table->string('password');
                $table->unsignedBigInteger('evenement_id');
                $table->string('code_vente', 6)->nullable();
                $table->boolean('actif')->default(true);
                $table->unsignedInteger('tickets_count')->default(0);
                $table->decimal('montant_total', 12, 2)->default(0);
                $table->timestamp('dernier_acces')->nullable();
                $table->string('session_cle', 64)->nullable();
                $table->timestamp('session_expire_le')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('evenement')) {
            Schema::create('evenement', function (Blueprint $table) {
                $table->id();
                $table->string('titre');
                $table->string('slug')->unique();
                $table->string('statut')->default('publie');
                $table->dateTime('date_event')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('evenement_dates')) {
            Schema::create('evenement_dates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('evenement_id');
                $table->dateTime('date_debut')->nullable();
                $table->unsignedInteger('ordre')->default(0);
                $table->unsignedInteger('capacite')->nullable();
            });
        }

        if (! Schema::hasTable('ticket')) {
            Schema::create('ticket', function (Blueprint $table) {
                $table->id();
                $table->boolean('compte_capacite')->default(true);
                $table->unsignedBigInteger('evenement_id');
                $table->unsignedBigInteger('evenement_date_id')->nullable();
                $table->unsignedBigInteger('agent_vente_id')->nullable();
                $table->string('code_unique')->unique();
                $table->string('statut_paiement')->default('payé');
                $table->string('email_acheteur')->nullable();
                $table->boolean('annule')->default(false);
                $table->dateTime('expire_at')->nullable();
                $table->dateTime('date_achat')->nullable();
                $table->timestamp('dernier_renvoi_at')->nullable();
                $table->unsignedInteger('renvoi_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('agent_vente_notifications')) {
            Schema::create('agent_vente_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('agent_vente_id');
                $table->unsignedBigInteger('evenement_id')->nullable();
                $table->string('titre');
                $table->text('message');
                $table->string('type')->nullable();
                $table->string('destinataire_type')->nullable();
                $table->json('data')->nullable();
                $table->timestamp('lu_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('journal_actions')) {
            Schema::create('journal_actions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id')->nullable();
                $table->unsignedBigInteger('agent_vente_id')->nullable();
                $table->unsignedBigInteger('evenement_id')->nullable();
                $table->string('action', 50);
                $table->string('statut_avant', 30)->nullable();
                $table->string('statut_apres', 30)->nullable();
                $table->string('reference', 255)->nullable();
                $table->json('details')->nullable();
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at');
            });
        }

        if (! Schema::hasTable('logs')) {
            Schema::create('logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id')->nullable();
                $table->unsignedBigInteger('agent_id')->nullable();
                $table->string('type_operation');
                $table->json('details')->nullable();
                $table->string('ip')->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();
            });
        }
    }
}
