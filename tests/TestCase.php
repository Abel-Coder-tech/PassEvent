<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    /**
     * Certains tests créent leurs tables à la main (schéma réduit). On leur
     * ajoute les colonnes introduites par les dernières migrations afin que
     * les modèles puissent toujours les écrire.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (Schema::hasTable('evenement') && ! Schema::hasColumn('evenement', 'cashback_pourcentage')) {
            Schema::table('evenement', fn (Blueprint $t) => $t->decimal('cashback_pourcentage', 5, 2)->default(0));
        }
        if (Schema::hasTable('ticket') && ! Schema::hasColumn('ticket', 'cashback_montant')) {
            Schema::table('ticket', fn (Blueprint $t) => $t->decimal('cashback_montant', 10, 2)->default(0));
        }
        if (Schema::hasTable('affiliate_commissions') && ! Schema::hasColumn('affiliate_commissions', 'cashback_montant')) {
            Schema::table('affiliate_commissions', fn (Blueprint $t) => $t->decimal('cashback_montant', 10, 2)->default(0));
        }
    }
}
