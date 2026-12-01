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

    /*
    |--------------------------------------------------------------------------
    | Données de démonstration
    |--------------------------------------------------------------------------
    |
    | En production, `php artisan db:seed` n'insère aucune donnée de démo
    | tant que QREATERY_SEED_DEMO n'est pas à true. Les seeders de démo ne
    | suppriment jamais les restaurants ni les comptes existants.
    |
    */

    'seed_demo' => (bool) env('QREATERY_SEED_DEMO', false),

];
