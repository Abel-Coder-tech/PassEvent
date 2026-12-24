<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// L'email d'un agent est libéré quand son événement est passé : il ne peut
// donc plus être unique en base (l'unicité est vérifiée dans l'application).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->index('email');
        });
        Schema::table('agents_vente', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropIndex(['email']);
            $table->unique('email');
        });
        Schema::table('agents_vente', function (Blueprint $table) {
            $table->dropIndex(['email']);
            $table->unique('email');
        });
    }
};
