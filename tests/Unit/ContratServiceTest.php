<?php

namespace Tests\Unit;

use App\Models\Evenement;
use App\Models\User;
use App\Services\ContratService;
use Tests\TestCase;

class ContratServiceTest extends TestCase
{
    public function test_contract_renders_the_current_dashboard_and_physical_commission_rates(): void
    {
        $user = new User([
            'nom' => 'Doe',
            'prenom' => 'John',
            'email' => 'john@example.com',
            'commission_pourcentage' => 7.5,
            'commission_physique' => 8.5,
        ]);

        $data = app(ContratService::class)->viewData($user);

        $this->assertSame(4.0, $data['commission_eticket']); // payée par l'acheteur
        $this->assertSame(8.5, $data['commission_physique']);

        $html = app(ContratService::class)->render($user);

        $this->assertStringContainsString('4,0 %', $html);
        $this->assertStringContainsString('3 %', $html);
        $this->assertStringContainsString('quelle que soit la quantité', $html);
        $this->assertStringNotContainsString('5% à 10%', $html);
    }

    public function test_contract_reflects_a_changed_physical_commission_rate(): void
    {
        $user = new User([
            'nom' => 'Doe',
            'prenom' => 'John',
            'email' => 'john@example.com',
            'commission_pourcentage' => 10,
            'commission_physique' => 6.5,
        ]);

        $html = app(ContratService::class)->render($user);

        $this->assertStringContainsString('3 %', $html);
        $this->assertStringContainsString('quelle que soit la quantité', $html);
        $this->assertStringNotContainsString('6,5 %', $html);
    }

    public function test_contract_uses_default_commission_when_no_dashboard_rate_is_set(): void
    {
        $user = new User([
            'nom' => 'Doe',
            'prenom' => 'John',
            'email' => 'john@example.com',
            'commission_physique' => 5,
        ]);

        $data = app(ContratService::class)->viewData($user);

        $this->assertSame(4.0, $data['commission_eticket']);
    }

    public function test_event_specific_commission_does_not_change_the_contract_rate(): void
    {
        $user = new User([
            'nom' => 'Doe',
            'prenom' => 'John',
            'email' => 'john@example.com',
            'commission_pourcentage' => 8,
            'commission_physique' => 5,
        ]);

        $evenement = new Evenement([
            'titre' => 'Événement avec taux spécifique',
            'commission_pourcentage' => 5,
        ]);
        $user->setRelation('evenements', collect([$evenement]));

        $data = app(ContratService::class)->viewData($user);

        $this->assertSame(4.0, $data['commission_eticket']);
        $this->assertSame(8.0, $user->commissionPourcentage());
    }

    public function test_le_contrat_explique_qui_paie_la_commission(): void
    {
        $source = file_get_contents(resource_path('views/site/contrat-prestation.blade.php'));

        $this->assertStringContainsString("L'Organisateur choisit, pour chaque événement, qui la supporte", $source);
        $this->assertStringContainsString("la part à la charge de l'Organisateur reste donc due par lui", $source);
        $this->assertStringNotContainsString("intégralement supportés par l'acheteur", $source);
        $this->assertStringNotContainsString("payée par l'acheteur", $source);
    }
}
