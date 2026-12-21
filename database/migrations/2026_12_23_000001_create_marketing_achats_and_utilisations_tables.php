<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_achats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10); // sms | email
            $table->string('pack', 30);
            $table->unsignedInteger('quantite');
            $table->decimal('montant', 12, 2);
            $table->string('statut', 20)->default('en_attente_paiement');
            $table->string('reference_paiement', 60)->unique();
            $table->string('fedapay_transaction_id')->nullable();
            $table->timestamps();
        });

        Schema::create('marketing_utilisations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evenement_id')->nullable()->constrained('evenement')->nullOnDelete();
            $table->string('type', 10); // sms | email
            $table->unsignedInteger('quantite')->default(0);
            $table->text('detail')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_utilisations');
        Schema::dropIfExists('marketing_achats');
    }
};
