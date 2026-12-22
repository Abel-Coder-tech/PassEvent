<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * La capacité est un plafond : si les tarifs ne la couvrent pas entièrement,
 * on affiche un avertissement et un bouton pour répartir le reste.
 */
class RepartitionCapaciteTest extends TestCase
{
    public function test_la_jauge_signale_les_places_non_reparties_et_propose_de_les_repartir(): void
    {
        $source = file_get_contents(resource_path('views/evenements/create.blade.php'));

        $this->assertStringContainsString('wz-repartition-alerte', $source);
        $this->assertStringContainsString('non réparties', $source);
        $this->assertStringContainsString('id="wz-repartir"', $source);
        $this->assertStringContainsString("cible.id === 'wz-repartir'", $source);
        $this->assertStringContainsString('place(s) non réparties sur', $source);
    }

    public function test_le_depassement_reste_bloque(): void
    {
        $source = file_get_contents(resource_path('views/evenements/create.blade.php'));

        $this->assertStringContainsString('Le total des places dépasse la capacité de l’événement', $source);
    }
}
