<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nouvelle grille des tickets physiques :
     *  - 3 % si la capacité déclarée est < 500, 2 % si elle est >= 500 ;
     *  - le taux 2 % est provisoire : révisé à 3 % à la clôture si moins de
     *    500 billets ont réellement été générés ;
     *  - prix d'impression (papier A4 / bracelet Tyvek) payé à la génération.
     *
     * Les lots existants ne sont pas modifiés (valeurs par défaut).
     */
    public function up(): void
    {
        Schema::table('lots_physiques', function (Blueprint $table) {
            $table->unsignedInteger('commission_capacite_reference')->nullable()->after('commission_pourcentage');
            $table->boolean('commission_provisoire')->default(false)->after('commission_capacite_reference');
            $table->decimal('commission_ajustee', 10, 2)->default(0)->after('montant_commission');
            $table->decimal('montant_impression', 10, 2)->default(0)->after('commission_ajustee');
            $table->timestamp('commission_revisee_le')->nullable()->after('commission_provisoire');
        });
    }

    public function down(): void
    {
        Schema::table('lots_physiques', function (Blueprint $table) {
            $table->dropColumn([
                'commission_capacite_reference',
                'commission_provisoire',
                'commission_ajustee',
                'montant_impression',
                'commission_revisee_le',
            ]);
        });
    }
};
