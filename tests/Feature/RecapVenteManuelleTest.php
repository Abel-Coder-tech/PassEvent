<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Le récapitulatif de la vente manuelle doit afficher le montant total que
 * le client paiera via FedaPay (prix + commission), avant l'ouverture du
 * checkout, et seulement pour les événements soumis au nouveau régime.
 */
class RecapVenteManuelleTest extends TestCase
{
    public function test_le_recap_montre_le_detail_et_le_total_client(): void
    {
        $source = file_get_contents(resource_path('views/ventes-manuelles/create.blade.php'));

        $this->assertStringContainsString('data-part-frais=', $source);
        $this->assertStringContainsString('recapCommissionRow', $source);
        $this->assertStringContainsString('Total à payer', $source);
        $this->assertStringContainsString('Frais de service (', $source);
        $this->assertStringContainsString('totalClient', $source);
        $this->assertStringContainsString("methodeSelect.value === 'mobile'", $source);
    }
}
