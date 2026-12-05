<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Générateur procédural d'exercices pour une notion : énoncé tiré au hasard, réponse calculée en PHP.
 */
interface Generateur
{
    /**
     * Slug de la notion du référentiel couverte par ce générateur.
     */
    public static function notion(): string;

    /**
     * Un exercice de la difficulté demandée (1 à 3).
     */
    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere;
}
