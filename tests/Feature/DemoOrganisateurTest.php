<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoOrganisateurTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_demo_est_publique_et_propose_les_quatre_actions(): void
    {
        $page = $this->get(route('demo'))->assertOk()->assertSee('Rien n’est enregistré');
        foreach (['creer', 'vente', 'retrait', 'physique'] as $action) {
            $page->assertSee('data-demo-action="'.$action.'"', false);
        }
    }

    // Garde-fou : la démo ne doit rien envoyer ni conserver
    public function test_le_script_de_la_demo_n_envoie_et_ne_stocke_rien(): void
    {
        $code = preg_replace('#/\*.*?\*/|//[^\n]*#s', '', file_get_contents(public_path('js/demo-organisateur.js')));
        foreach (['fetch(', 'XMLHttpRequest', 'sendBeacon', 'localStorage', 'sessionStorage', 'document.cookie', 'indexedDB', '<form', 'WebSocket'] as $interdit) {
            $this->assertStringNotContainsString($interdit, $code);
        }
    }
}
