<?php

return [
    /*
     * Packs SMS vendus depuis le tableau de bord organisateur.
     */
    'sms' => [
        'demarrage' => [
            'label' => 'Pack Démarrage',
            'quantite' => 500,
            'prix' => 10000,
        ],
        'croissance' => [
            'label' => 'Pack Croissance',
            'quantite' => 2000,
            'prix' => 36000,
        ],
        'majeur' => [
            'label' => 'Pack Événement Majeur',
            'quantite' => 10000,
            'prix' => 150000,
        ],
    ],

    /*
     * Emails : gratuit jusqu'à 500 par événement, puis forfait 5 000 F
     * donnant droit à 2 000 emails supplémentaires.
     */
    'email' => [
        'gratuit_par_evenement' => 500,
        'prix_forfait' => 5000,
        'quantite' => 2000,
    ],
];
