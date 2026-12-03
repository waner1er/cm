<?php

namespace App\Exercises;

/**
 * Origine d'un exercice.
 */
enum SourceExercice: string
{
    /** Importé d'un lot JSON de `database/exercices/`. */
    case Lot = 'lot';

    /** Saisi dans l'admin. */
    case Manuel = 'manuel';

    /** Produit par un générateur procédural (réponse calculée). */
    case Generateur = 'generateur';
}
