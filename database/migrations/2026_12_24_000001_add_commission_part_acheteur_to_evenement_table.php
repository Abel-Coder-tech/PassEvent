<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Part de la commission e-ticket (en points de %) payée par l'acheteur,
     * choisie par l'organisateur à la création de l'événement : 0 = tout à sa
     * charge (par défaut), 4 = tout à l'acheteur, entre les deux = partage.
     *
     * NULL = événement antérieur à ce choix : ses règles ne changent pas
     * (ancien régime, ou 4 % acheteur depuis le 17/12/2026).
     */
    public function up(): void
    {
        Schema::table('evenement', function (Blueprint $table) {
            $table->decimal('commission_part_acheteur', 5, 2)->nullable()->default(0)->after('commission_nouvelle_regle');
        });

        DB::table('evenement')->update(['commission_part_acheteur' => null]);
    }

    public function down(): void
    {
        Schema::table('evenement', function (Blueprint $table) {
            $table->dropColumn('commission_part_acheteur');
        });
    }
};
