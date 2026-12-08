<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Bulles des compléments (type `bulles`) : « Touche les calculs qui font 100 ».
 *
 * 1 : dizaines (30 + 70) — 2 : tous les nombres (37 + 63) — 3 : compléments à 1 000 (375 + 625).
 */
class BullesComplements implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-astuces-calcul-mental';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $total = $difficulte === 3 ? 1000 : 100;
        $tirer = fn (): int => match ($difficulte) {
            1 => $hasard->getInt(1, 9) * 10,
            2 => $hasard->getInt(11, 89),
            default => $hasard->getInt(11, 98) * 10 + [0, 5][$hasard->getInt(0, 1)],
        };

        $premiers = self::differents(8, $tirer);
        $bonnes = array_map(fn (int $a): string => $a.' + '.($total - $a), array_slice($premiers, 0, 4));
        $pieges = array_map(function (int $a) use ($total, $difficulte, $hasard): string {
            $ecart = $difficulte === 1 ? 10 * $hasard->getInt(1, 2) : [1, 10, $difficulte === 3 ? 100 : 9][$hasard->getInt(0, 2)];

            return $a.' + '.($total - $a + ($hasard->getInt(0, 1) === 1 ? $ecart : -$ecart));
        }, array_slice($premiers, 4, 4));

        return self::bulles(
            $hasard,
            $difficulte,
            'Touche les calculs qui font '.Nombre::ecrire($total).'.',
            $bonnes,
            array_values(array_diff($pieges, $bonnes)),
            implode(' ; ', array_map(fn (string $calcul): string => $calcul.' = '.Nombre::ecrire($total), $bonnes)).'.',
            $total === 100 ? 'Les unités font 10, les dizaines font 9 : 37 + 63 → 7 + 3 = 10 et 30 + 60 = 90.' : 'Les centaines font 9 et le reste fait 100 : 375 + 625 → 75 + 25 = 100 et 300 + 600 = 900.',
        );
    }
}
