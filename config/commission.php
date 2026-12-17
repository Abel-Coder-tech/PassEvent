<?php

return [
    /*
     * Commission PaxEvent sur les e-tickets payants. Depuis la nouvelle règle,
     * elle est supportée par l'ACHETEUR, s'ajoute au prix affiché et n'est
     * jamais déduite des recettes de l'organisateur.
     *
     * La commission des tickets physiques reste réglée séparément
     * (Setting 'commission_physique' / 'commission_defaut').
     */
    'eticket_acheteur' => env('COMMISSION_ETICKET_ACHETEUR', 4.0),
];
