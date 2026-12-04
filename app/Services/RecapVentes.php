<?php

namespace App\Services;

use App\Models\Evenement;
use App\Models\Ticket;

// Chiffres des mails « veille » et « bilan » envoyés à l'organisateur.
// S'appuie sur BilanFinancier pour rester identique au solde de retrait.
class RecapVentes
{
    public static function pour(Evenement $evenement): array
    {
        $bilan = (new BilanFinancier)->pourEvenements(collect([$evenement]));

        $enLigne = $bilan['mobile_nb'];
        $physiques = $bilan['especes_nb'] + $bilan['physique_nb']; // guichet, agents, POS, planches
        $total = $enLigne + $physiques;

        $scannes = Ticket::where('evenement_id', $evenement->id)
            ->where('statut_paiement', 'payé')
            ->where('utilise', true)
            ->count();

        return [
            'total' => $total,
            'en_ligne' => $enLigne,
            'physiques' => $physiques,
            'scannes' => $scannes,
            'taux_presence' => $total > 0 ? (int) round($scannes * 100 / $total) : 0,
            'chiffre_affaires' => $bilan['montant_genere'],
            'net' => $bilan['net_organisateur'],
        ];
    }
}
