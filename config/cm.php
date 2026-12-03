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
    | pdf  : textes officiels (BO) lus par programme:extraire, en local seulement.
    |
    */

    'programme' => [
        'yaml' => database_path('programme'),
        'pdf' => storage_path('app/programmes'),
    ],

];
