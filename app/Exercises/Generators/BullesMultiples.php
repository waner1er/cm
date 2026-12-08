<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Bulles des multiples (type `bulles`) : « Touche tous les multiples de 5 ».
 *
 * 1 : multiples de 2, 5, 10 — 2 : de 3, 4, 6, 9 — 3 : de 7, 8, 11, 12, 25.
 */
class BullesMultiples implements Generateur
{
    public function notion(): string
    {
        return 'maths-multiples-diviseurs';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $diviseurs = [1 => [2, 5, 10], 2 => [3, 4, 6, 9], 3 => [7, 8, 11, 12, 25]][$difficulte];
        $n = $diviseurs[$hasard->getInt(0, count($diviseurs) - 1)];
        $bonnes = [];
        $pieges = [];

        while (count($bonnes) < 4) {
            $bonnes[$n * $hasard->getInt(2, intdiv(150, $n))] = true;
        }

        while (count($pieges) < 4) {
            $nombre = $hasard->getInt(11, 150);

            if ($nombre % $n !== 0) {
                $pieges[$nombre] = true;
            }
        }

        $bulles = $hasard->shuffleArray(array_map(strval(...), [...array_keys($bonnes), ...array_keys($pieges)]));

        return new ExerciceGenere(
            'bulles',
            $difficulte,
            ['consigne' => "Touche tous les multiples de {$n}.", 'bulles' => $bulles],
            ['bonnes' => array_values(array_keys(array_filter($bulles, fn (string $bulle): bool => (int) $bulle % $n === 0)))],
            "Un multiple de {$n} est dans la table de {$n} : ".implode(', ', array_keys($bonnes)).'.',
            match ($n) {
                2 => 'Un multiple de 2 se termine par 0, 2, 4, 6 ou 8.',
                5 => 'Un multiple de 5 se termine par 0 ou 5.',
                10 => 'Un multiple de 10 se termine par 0.',
                3, 9 => "Additionne les chiffres : si la somme est dans la table de {$n}, c’est gagné.",
                default => "Essaie de diviser par {$n} : le reste doit être 0.",
            },
        );
    }
}
