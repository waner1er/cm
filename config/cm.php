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

];
