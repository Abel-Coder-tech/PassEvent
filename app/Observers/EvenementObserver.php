<?php

namespace App\Observers;

use App\Models\Evenement;

/**
 * Observateur des événements.
 * Les liens existants suivent le taux de co-parrainage fixé par l'organisateur.
 */
class EvenementObserver
{
    public function updating(Evenement $evenement): void
    {
        // L'organisateur rouvre le co-parrainage : la règle normale s'applique,
        // une prochaine désactivation coupera les liens.
        if ($evenement->co_parrainage_actif && $evenement->liens_affiliation_maintenus) {
            $evenement->liens_affiliation_maintenus = false;
        }
    }

    public function updated(Evenement $evenement): void
    {
        // Réactivation ou nouveau taux : il s'applique à tous les liens, pour les
        // achats suivants. Les billets déjà achetés gardent le leur
        // (ticket.affiliation_pourcentage et cashback_montant).
        if ($evenement->co_parrainage_actif
            && $evenement->wasChanged(['co_parrainage_actif', 'co_parrainage_pourcentage'])) {
            $evenement->affiliateEventLinks()->update([
                'pourcentage' => (float) $evenement->co_parrainage_pourcentage,
            ]);
        }
    }
}
