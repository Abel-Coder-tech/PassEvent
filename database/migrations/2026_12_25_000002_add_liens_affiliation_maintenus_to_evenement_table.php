<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Désormais, désactiver le co-parrainage coupe les liens des affiliés. Avant
     * cette règle, ils continuaient de fonctionner : ceux des événements déjà
     * désactivés à la mise en ligne sont maintenus, pour ne rien interrompre.
     */
    public function up(): void
    {
        Schema::table('evenement', function (Blueprint $table) {
            $table->boolean('liens_affiliation_maintenus')->default(false)->after('co_parrainage_pourcentage');
        });

        DB::table('evenement')
            ->where('co_parrainage_actif', false)
            ->whereIn('id', DB::table('affiliate_event_links')->select('evenement_id'))
            ->update(['liens_affiliation_maintenus' => true]);
    }

    public function down(): void
    {
        Schema::table('evenement', function (Blueprint $table) {
            $table->dropColumn('liens_affiliation_maintenus');
        });
    }
};
