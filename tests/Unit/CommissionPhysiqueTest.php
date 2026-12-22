<?php

namespace Tests\Unit;

use App\Models\Evenement;
use App\Models\LotPhysique;
use App\Services\CommissionPhysique;
use Tests\TestCase;

class CommissionPhysiqueTest extends TestCase
{
    public function test_le_taux_est_fixe_a_trois_pourcent_quelle_que_soit_la_capacite(): void
    {
        foreach ([10, 499, 500, 1200] as $capacite) {
            $this->assertSame(3.0, CommissionPhysique::tauxInitial(new Evenement(['capacite' => $capacite])));
            $this->assertFalse(CommissionPhysique::estProvisoire(new Evenement(['capacite' => $capacite])));
        }
    }

    public function test_le_nombre_de_billets_par_feuille_vient_du_format(): void
    {
        $this->assertSame(8, CommissionPhysique::billetsParFeuille(LotPhysique::FORMATS['s1']));
        $this->assertSame(6, CommissionPhysique::billetsParFeuille(LotPhysique::FORMATS['s2']));
        $this->assertSame(2, CommissionPhysique::billetsParFeuille(LotPhysique::FORMATS['a5']));
    }

    public function test_le_prix_d_impression_suit_la_grille(): void
    {
        $papier = LotPhysique::FORMATS['s1']; // 8 billets par feuille A4

        $this->assertSame(265.0, CommissionPhysique::coutImpression('s1', $papier, 1));
        $this->assertSame(265.0, CommissionPhysique::coutImpression('s1', $papier, 8));
        $this->assertSame(530.0, CommissionPhysique::coutImpression('s1', $papier, 16));
        $this->assertSame(150.0, CommissionPhysique::coutImpression('br', LotPhysique::FORMATS['br'], 1));
        $this->assertSame(15000.0, CommissionPhysique::coutImpression('br', LotPhysique::FORMATS['br'], 100));
    }
}
