<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Compte créé via Google : le mot de passe est aléatoire et inconnu de l'utilisateur.
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('google_only')->default(false)->after('must_change_password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('google_only');
        });
    }
};
