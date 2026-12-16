<?php

return [
    /*
     * Défi anti-robot affiché après un blocage de connexion (calcul simple,
     * vérifié côté serveur). Mettre à false pour revenir à un message 429 sec.
     */
    'defi_connexion' => env('SECURITE_DEFI_CONNEXION', true),

    /*
     * Nombre d'IP distinctes sur un même compte, en 15 minutes, déclenchant
     * un verrou allongé d'une heure et une alerte.
     */
    'seuil_rotation_ip' => env('SECURITE_SEUIL_ROTATION_IP', 3),
];
