<?php

namespace Tests\Unit;

use App\Models\Evenement;
use App\Models\Ticket;
use App\Services\CommissionAcheteur;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Nouvelle règle : la commission e-ticket (4 %) est payée par l'acheteur,
 * s'ajoute au prix et n'est pas déduite des recettes de l'organisateur.
 */
class CommissionAcheteurTest extends TestCase
{
    private function ticketNouveau(array $attributs): Ticket
    {
        $ticket = new Ticket($attributs);
        $ticket->setRelation('evenement', new Evenement(['commission_nouvelle_regle' => true]));

        return $ticket;
    }

    public function test_le_taux_est_de_quatre_pourcent(): void
    {
        $this->assertSame(4.0, CommissionAcheteur::taux());
    }

    public function test_la_commission_s_ajoute_au_prix_du_billet(): void
    {
        $this->assertSame(40.0, CommissionAcheteur::sur(1000));
        $this->assertSame(1040.0, CommissionAcheteur::total(1000));
        $this->assertSame(0.0, CommissionAcheteur::total(0)); // billet gratuit
        $this->assertSame(52.0, CommissionAcheteur::sur(1300));
    }

    public function test_les_billets_physiques_et_gratuits_sont_exclus(): void
    {
        $this->assertFalse(CommissionAcheteur::estSoumis($this->ticketNouveau(['montant' => 1000, 'source' => 'physique'])));
        $cash = $this->ticketNouveau(['montant' => 1000, 'methode_paiement' => 'especes']);
        $this->assertFalse(CommissionAcheteur::estSoumis($cash)); // espèces : payé par l'organisateur
        $this->assertTrue(CommissionAcheteur::estPayeeParOrganisateur($cash));
        $this->assertSame(40.0, CommissionAcheteur::surEspeces(1000));
        $this->assertFalse(CommissionAcheteur::estSoumis($this->ticketNouveau(['montant' => 0])));
        $this->assertTrue(CommissionAcheteur::estSoumis($this->ticketNouveau(['montant' => 1000])));
    }

    public function test_le_total_d_une_commande_inclut_les_commissions(): void
    {
        $tickets = new Collection([
            $this->ticketNouveau(['montant' => 1000]),
            $this->ticketNouveau(['montant' => 500]),
            $this->ticketNouveau(['montant' => 0]), // jour gratuit
            new Ticket(['montant' => 1000, 'methode_paiement' => 'especes']), // commission due par l'organisateur
        ]);

        $this->assertSame(60.0, CommissionAcheteur::surCollection($tickets));
        $this->assertSame(2560.0, CommissionAcheteur::totalCollection($tickets));
        $this->assertSame(40.0, CommissionAcheteur::surCollectionOrganisateur($tickets));
    }

    public function test_les_evenements_deja_en_cours_gardent_l_ancien_regime(): void
    {
        // Ancien événement : 5 % à la charge de l'organisateur, acheteur non débité.
        $ancien = new Ticket(['montant' => 1000, 'methode_paiement' => 'mtn']);
        $ancien->setRelation('evenement', new Evenement([
            'commission_nouvelle_regle' => false,
            'commission_pourcentage' => 5,
        ]));

        $this->assertFalse(CommissionAcheteur::estSoumis($ancien));
        $this->assertTrue(CommissionAcheteur::estPayeeParOrganisateur($ancien));
        $this->assertSame(50.0, CommissionAcheteur::surOrganisateur($ancien));
        $this->assertSame(1000.0, CommissionAcheteur::totalCollection(collect([$ancien])));

        // Nouvel événement : 4 % payés par l'acheteur.
        $nouveau = new Ticket(['montant' => 1000, 'methode_paiement' => 'mtn']);
        $nouveau->setRelation('evenement', new Evenement(['commission_nouvelle_regle' => true]));

        $this->assertTrue(CommissionAcheteur::estSoumis($nouveau));
        $this->assertSame(1040.0, CommissionAcheteur::totalCollection(collect([$nouveau])));

        // Nouvel événement, espèces : 4 % à la charge de l'organisateur.
        $especes = new Ticket(['montant' => 1000, 'methode_paiement' => 'especes']);
        $especes->setRelation('evenement', new Evenement(['commission_nouvelle_regle' => true]));

        $this->assertFalse(CommissionAcheteur::estSoumis($especes));
        $this->assertSame(40.0, CommissionAcheteur::surOrganisateur($especes));
        $this->assertSame(1000.0, CommissionAcheteur::totalCollection(collect([$especes])));
    }
}
