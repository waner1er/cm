<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Inscriptions parent
    |--------------------------------------------------------------------------
    |
    | Ouvre la page d'inscription du panel /parent. À fermer en production
    | une fois le compte de la famille créé.
    |
    */

    'inscriptions_ouvertes' => (bool) env('INSCRIPTIONS_OUVERTES', false),

    /*
    |--------------------------------------------------------------------------
    | Référentiel du programme
    |--------------------------------------------------------------------------
    |
    | yaml : fichiers relus à la main, lus par programme:importer.
    |
    */

    'programme' => [
        'yaml' => database_path('programme'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Réservoirs des générateurs
    |--------------------------------------------------------------------------
    |
    | Listes relues (mots, paires, bulles) dans lesquelles les générateurs tirent
    | au hasard pour que chaque séance soit différente : {matiere}/{notion}.yaml.
    |
    */

    'reservoirs' => database_path('reservoirs'),

    /*
    |--------------------------------------------------------------------------
    | Banques d'exercices
    |--------------------------------------------------------------------------
    |
    | Lots JSON rédigés en session puis relus : {matiere}/{notion}.json.
    | Lus par exercices:importer, réécrits par exercices:exporter.
    |
    */

    'exercices' => database_path('exercices'),

];
