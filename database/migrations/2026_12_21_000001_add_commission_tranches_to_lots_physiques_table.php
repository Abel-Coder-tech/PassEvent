<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La commission des nouveaux lots est calculée par tranche : 3 % pour les
     * 500 premiers billets générés de l'événement, 2 % au-delà. On conserve le
     * détail des tranches appliquées à chaque lot.
     */
    public function up(): void
    {
        Schema::table('lots_physiques', function (Blueprint $table) {
            $table->json('commission_tranches')->nullable()->after('commission_pourcentage');
        });
    }

    public function down(): void
    {
        Schema::table('lots_physiques', function (Blueprint $table) {
            $table->dropColumn('commission_tranches');
        });
    }
};
