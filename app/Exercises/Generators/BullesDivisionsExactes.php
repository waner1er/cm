<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Bulles des divisions qui tombent juste (type `bulles`) : le reste est 0.
 *
 * 1 : par 2, 5 ou 10 — 2 : par 3 à 9 — 3 : par 3 à 9, dividendes jusqu'à 200.
 */
class BullesDivisionsExactes implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-division-euclidienne';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $diviseurs = $difficulte === 1 ? [2, 5, 10] : [3, 4, 6, 7, 8, 9];
        $diviseur = $diviseurs[$hasard->getInt(0, count($diviseurs) - 1)];
        $maxQuotient = $difficulte === 3 ? intdiv(200, $diviseur) : 10;
        $quotients = self::differents(8, fn (): int => $hasard->getInt(2, $maxQuotient));

        $bonnes = array_map(fn (int $q): string => ($q * $diviseur)." ÷ {$diviseur}", array_slice($quotients, 0, 4));
        $pieges = array_map(fn (int $q): string => ($q * $diviseur + $hasard->getInt(1, $diviseur - 1))." ÷ {$diviseur}", array_slice($quotients, 4, 4));

        return self::bulles(
            $hasard,
            $difficulte,
            'Touche les divisions qui tombent juste (le reste est 0).',
            $bonnes,
            array_values(array_diff($pieges, $bonnes)),
            'Elles tombent juste car le nombre est dans la table de '.$diviseur.' : '.implode(' ; ', array_map(fn (int $q): string => ($q * $diviseur)." = {$q} × {$diviseur}", array_slice($quotients, 0, 4))).'.',
            "Le nombre doit être dans la table de {$diviseur}.",
        );
    }
}
