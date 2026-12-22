<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Feedback visuel global : chaque action affiche un spinner dans le bouton.
 */
class LoadingBoutonsTest extends TestCase
{
    public function test_tous_les_layouts_incluent_le_script(): void
    {
        $layouts = [
            'layouts/app.blade.php',
            'layouts/public.blade.php',
            'layouts/affiliate.blade.php',
            'layouts/agent.blade.php',
            'layouts/agent-vente.blade.php',
            'superadmin/layouts/master.blade.php',
        ];

        foreach ($layouts as $layout) {
            $source = file_get_contents(resource_path('views/'.$layout));
            $this->assertStringContainsString("partials.loading-boutons", $source, $layout);
        }
    }

    public function test_les_formulaires_ayant_deja_leur_propre_spinner_sont_ignores(): void
    {
        $formulaires = [
            'admin/retraits/index.blade.php',
            'admin/lots-physiques/template.blade.php',
            'admin/lots-physiques/assistant.blade.php',
            'admin/scan/index.blade.php',
            'admin/scan/access.blade.php',
            'admin/profil/etape2.blade.php',
            'ventes-manuelles/create.blade.php',
            'superadmin/lots-physiques/template.blade.php',
        ];

        foreach ($formulaires as $vue) {
            $source = file_get_contents(resource_path('views/'.$vue));
            $this->assertStringContainsString('data-loading="manual"', $source, $vue);
        }
    }

    public function test_la_page_de_connexion_contient_le_script_de_chargement(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-loading-started', false);
    }
}
