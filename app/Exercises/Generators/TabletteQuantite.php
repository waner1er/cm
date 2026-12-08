<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Fraction d'une quantité sur une tablette de chocolat (type `tablette`), toutes difficultés.
 */
class TabletteQuantite extends TabletteFractions
{
    public function notion(): string
    {
        return 'maths-fraction-dune-quantite';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        return $this->tablette($difficulte, $hasard);
    }
}
