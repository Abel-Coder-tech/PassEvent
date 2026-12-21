<?php

return [
    /*
     * Commission PaxEvent sur les e-tickets payants. L'organisateur choisit
     * pour chaque événement qui la paie : lui (par défaut), l'acheteur, ou les
     * deux (evenement.commission_part_acheteur).
     *
     * La commission des tickets physiques reste réglée séparément
     * (Setting 'commission_physique' / 'commission_defaut').
     */
    'eticket_acheteur' => env('COMMISSION_ETICKET_ACHETEUR', 4.0),
];
