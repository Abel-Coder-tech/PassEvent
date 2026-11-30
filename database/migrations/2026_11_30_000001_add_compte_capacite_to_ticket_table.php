<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Les billets physiques des lots de la plateforme occupent désormais une place
// comme les billets en ligne. Ceux des QR « hors plateforme » et des événements
// internes restent hors jauge.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket', function (Blueprint $table) {
            $table->boolean('compte_capacite')->default(true)->after('source');
            $table->index(['evenement_id', 'compte_capacite', 'statut_paiement'], 'ticket_capacite_index');
        });

        $ids = DB::table('ticket')
            ->join('lots_physiques', 'ticket.lot_physique_id', '=', 'lots_physiques.id')
            ->leftJoin('evenement', 'lots_physiques.evenement_id', '=', 'evenement.id')
            ->where(function ($query) {
                $query->where('lots_physiques.externe', true)
                    ->orWhere('evenement.interne', true);
            })
            ->pluck('ticket.id');

        foreach ($ids->chunk(500) as $chunk) {
            DB::table('ticket')->whereIn('id', $chunk)->update(['compte_capacite' => false]);
        }

        // Les billets physiques existants n'ont pas de jour : on reprend celui
        // du tarif pour que les événements multi-jours ne comptent pas un billet
        // « Jour 2 » sur toutes les dates (un pack reste sans jour).
        DB::table('ticket as t')
            ->join('tarifs as tr', 't.tarif_id', '=', 'tr.id')
            ->select('t.id as ticket_id', 'tr.evenement_date_id as date_id')
            ->whereNotNull('t.lot_physique_id')
            ->whereNull('t.evenement_date_id')
            ->orderBy('t.id')
            ->chunk(500, function ($lignes) {
                foreach ($lignes as $ligne) {
                    DB::table('ticket')->where('id', $ligne->ticket_id)
                        ->update(['evenement_date_id' => $ligne->date_id]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('ticket', function (Blueprint $table) {
            $table->dropIndex('ticket_capacite_index');
            $table->dropColumn('compte_capacite');
        });
    }
};
