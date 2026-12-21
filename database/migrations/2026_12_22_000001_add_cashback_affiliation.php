<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cashback accordé à l'acheteur quand il achète via un lien de coparrainage.
     * Il est prélevé sur la commission de l'affilié (jamais en plus pour l'organisateur).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('evenement', 'cashback_pourcentage')) {
            Schema::table('evenement', function (Blueprint $table) {
                $table->decimal('cashback_pourcentage', 5, 2)->default(0)->after('co_parrainage_pourcentage');
            });
        }

        if (! Schema::hasColumn('ticket', 'cashback_montant')) {
            Schema::table('ticket', function (Blueprint $table) {
                $table->decimal('cashback_montant', 10, 2)->default(0)->after('montant_reduction');
            });
        }

        if (! Schema::hasColumn('affiliate_commissions', 'cashback_montant')) {
            Schema::table('affiliate_commissions', function (Blueprint $table) {
                $table->decimal('cashback_montant', 10, 2)->default(0)->after('montant');
            });
        }
    }

    public function down(): void
    {
        Schema::table('affiliate_commissions', function (Blueprint $table) {
            $table->dropColumn('cashback_montant');
        });
        Schema::table('ticket', function (Blueprint $table) {
            $table->dropColumn('cashback_montant');
        });
        Schema::table('evenement', function (Blueprint $table) {
            $table->dropColumn('cashback_pourcentage');
        });
    }
};
