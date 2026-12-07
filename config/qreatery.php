<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Coordonnées publiques de Qreatery
    |--------------------------------------------------------------------------
    |
    | Affichées dans le pied de page du site vitrine et utilisées par les
    | boutons « Choisir cette formule ». Les champs vides ne sont pas affichés.
    |
    */

    'contact' => [
        'email' => env('QREATERY_CONTACT_EMAIL', 'contact@qreatery.com'),
        'phone' => env('QREATERY_CONTACT_PHONE'),
        'whatsapp' => env('QREATERY_CONTACT_WHATSAPP'),
        'address' => env('QREATERY_CONTACT_ADDRESS', "Abidjan, Côte d'Ivoire"),
    ],

];
