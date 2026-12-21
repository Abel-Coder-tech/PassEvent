<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Taux d'affiliation figé à l'achat : un changement de taux ne concerne que
     * les achats suivants. NULL = billet sans lien, ou antérieur à cette colonne.
     */
    public function up(): void
    {
        Schema::table('ticket', function (Blueprint $table) {
            $table->decimal('affiliation_pourcentage', 5, 2)->nullable()->after('cashback_montant');
        });
    }

    public function down(): void
    {
        Schema::table('ticket', function (Blueprint $table) {
            $table->dropColumn('affiliation_pourcentage');
        });
    }
};
