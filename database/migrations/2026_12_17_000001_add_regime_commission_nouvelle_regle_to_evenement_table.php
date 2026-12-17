<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Les événements déjà présents gardent l'ancien régime (commission à la
     * charge de l'organisateur). Les événements créés après cette migration
     * appliquent la nouvelle règle : 4 % payés par l'acheteur (sauf espèces).
     */
    public function up(): void
    {
        Schema::table('evenement', function (Blueprint $table) {
            $table->boolean('commission_nouvelle_regle')->default(true)->after('commission_pourcentage');
        });

        // Les lignes existantes restent sous l'ancien régime.
        DB::table('evenement')->update(['commission_nouvelle_regle' => false]);
    }

    public function down(): void
    {
        Schema::table('evenement', function (Blueprint $table) {
            $table->dropColumn('commission_nouvelle_regle');
        });
    }
};
