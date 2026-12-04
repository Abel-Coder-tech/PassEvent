<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mémorise l'envoi des mails automatiques (cron) pour ne jamais les envoyer deux fois.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('rappel_profil_envoye_le')->nullable();
        });

        Schema::table('evenement', function (Blueprint $table) {
            $table->timestamp('mail_veille_envoye_le')->nullable();
            $table->timestamp('mail_bilan_envoye_le')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('rappel_profil_envoye_le');
        });

        Schema::table('evenement', function (Blueprint $table) {
            $table->dropColumn(['mail_veille_envoye_le', 'mail_bilan_envoye_le']);
        });
    }
};
