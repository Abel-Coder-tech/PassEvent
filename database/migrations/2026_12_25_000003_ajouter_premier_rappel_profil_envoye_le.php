<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Mémorise la date du PREMIER rappel « profil incomplet ». La colonne
// historique rappel_profil_envoye_le est écrasée à chaque relance manuelle :
// celle-ci garde la date d'origine pour l'affichage dans le back-office.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('premier_rappel_envoye_le')->nullable()->after('rappel_profil_envoye_le');
        });

        // Les comptes déjà relancés gardent la date connue comme première date.
        DB::table('users')
            ->whereNotNull('rappel_profil_envoye_le')
            ->whereNull('premier_rappel_envoye_le')
            ->update(['premier_rappel_envoye_le' => DB::raw('rappel_profil_envoye_le')]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('premier_rappel_envoye_le');
        });
    }
};
