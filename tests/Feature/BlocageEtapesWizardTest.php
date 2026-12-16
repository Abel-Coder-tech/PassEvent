<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Les assistants en plusieurs étapes ne doivent pas pouvoir être sautés
 * en cliquant directement sur une étape ultérieure de la barre latérale.
 */
class BlocageEtapesWizardTest extends TestCase
{
    public function test_la_vente_manuelle_valide_les_etapes_avant_de_sauter(): void
    {
        $source = file_get_contents(resource_path('views/ventes-manuelles/create.blade.php'));

        $this->assertStringContainsString('function allerAvecGarde', $source);
        $this->assertStringContainsString('allerAvecGarde(b.dataset.aller)', $source);
        $this->assertStringContainsString('validerEtape(nom)', $source);
    }

    public function test_la_creation_devenement_valide_les_etapes_avant_de_sauter(): void
    {
        $source = file_get_contents(resource_path('views/evenements/create.blade.php'));

        $this->assertStringContainsString('function allerAvecGarde', $source);
        $this->assertStringContainsString('allerAvecGarde(cible.dataset.aller)', $source);
        $this->assertStringContainsString('valider(nom)', $source);
    }

    public function test_la_demande_qr_valide_letape_avant_de_sauter(): void
    {
        $source = file_get_contents(resource_path('views/partials/demande-superadmin-modal.blade.php'));

        $this->assertStringContainsString('cible > qrSousEtape', $source);
        $this->assertStringContainsString('validerQuantites()', $source);
        $this->assertStringContainsString('allerQr(b.dataset.qrAller)', $source);
    }

    public function test_lassistant_lots_physiques_garde_deja_les_sauts(): void
    {
        $source = file_get_contents(resource_path('views/admin/lots-physiques/assistant.blade.php'));

        $this->assertStringContainsString('etapeMaxAccessible()', $source);
        $this->assertStringContainsString("showToast('error'", $source);
    }
}
