<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Carré magique 3 × 3 tiré du carré de base (1 à 9) : symétrie, multiplication et décalage au hasard.
 *
 * 1 : nombres de 1 à 9, 3 cases vides — 2 : nombres décalés, 4 cases — 3 : nombres multipliés et décalés, 5 cases.
 */
class CarreMagiqueAleatoire implements Generateur
{
    private const BASE = [2, 7, 6, 9, 5, 1, 4, 3, 8];

    /**
     * Les 8 symétries du carré (rotations et retournements), en index de cases.
     */
    private const SYMETRIES = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8], [6, 3, 0, 7, 4, 1, 8, 5, 2], [8, 7, 6, 5, 4, 3, 2, 1, 0], [2, 5, 8, 1, 4, 7, 0, 3, 6],
        [2, 1, 0, 5, 4, 3, 8, 7, 6], [6, 7, 8, 3, 4, 5, 0, 1, 2], [0, 3, 6, 1, 4, 7, 2, 5, 8], [8, 5, 2, 7, 4, 1, 6, 3, 0],
    ];

    public function notion(): string
    {
        return 'maths-problemes-additifs';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $symetrie = self::SYMETRIES[$hasard->getInt(0, 7)];
        [$facteur, $decalage] = match ($difficulte) {
            1 => [1, 0],
            2 => [1, $hasard->getInt(1, 20)],
            default => [$hasard->getInt(2, 5), $hasard->getInt(0, 30)],
        };
        $solution = array_map(fn (int $i): int => self::BASE[$i] * $facteur + $decalage, $symetrie);
        $vides = array_slice($hasard->shuffleArray(range(0, 8)), 0, 2 + $difficulte);
        $grille = array_map(fn (int $i): ?int => in_array($i, $vides, true) ? null : $solution[$i], range(0, 8));
        $somme = 3 * $solution[4];

        return new ExerciceGenere(
            'carre_magique',
            $difficulte,
            ['consigne' => 'Complète le carré magique : chaque ligne, chaque colonne et chaque diagonale doit avoir la même somme.', 'grille' => $grille],
            ['grille' => $solution],
            "Chaque ligne, colonne et diagonale fait {$somme}.",
            'Cherche d’abord une ligne complète pour connaître la somme magique.',
        );
    }
}
