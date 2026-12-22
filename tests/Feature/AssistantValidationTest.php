<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Validation immédiate de l'assistant de vente physique : quantités et images
 * sont vérifiées dès la saisie, sans attendre l'envoi du formulaire.
 */
class AssistantValidationTest extends TestCase
{
    public function test_la_validation_est_immediate(): void
    {
        $source = file_get_contents(resource_path('views/admin/lots-physiques/assistant.blade.php'));

        $this->assertStringContainsString('validerQuantitesLive()', $source);
        $this->assertStringContainsString('erreurQuantites', $source);
        $this->assertStringContainsString('syncLimiteFormats()', $source);
        $this->assertStringContainsString('derniereErreurImages', $source);
        $this->assertStringContainsString('majBouton();', $source);
        $this->assertStringContainsString('TAILLE_MAX_IMAGE', $source);
        $this->assertStringNotContainsString('10 * 1024 * 1024', $source);
        $this->assertStringNotContainsString('Facultatif, décoché par défaut', $source);
        $this->assertStringContainsString('265 F/planche A4', $source);
    }

    public function test_les_quatre_etapes_sont_toujours_presentes(): void
    {
        $source = file_get_contents(resource_path('views/admin/lots-physiques/assistant.blade.php'));

        foreach (['evenement', 'quantites', 'template', 'recap'] as $etape) {
            $this->assertStringContainsString('data-aller="'.$etape.'"', $source);
        }
        $this->assertStringContainsString("const ETAPES = ['evenement', 'quantites', 'template', 'recap']", $source);
    }
}
