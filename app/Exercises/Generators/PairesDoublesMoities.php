<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Memory des doubles et des moitiés (type `paires`).
 *
 * 1 : nombres jusqu'à 50 — 2 : jusqu'à 250 — 3 : jusqu'à 1 000, avec quelques décimaux.
 */
class PairesDoublesMoities implements Generateur
{
    public function notion(): string
    {
        return 'maths-calcul-mental-numeration';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $maximum = [1 => 50, 2 => 250, 3 => 1000][$difficulte];
        $paires = [];
        $vus = [];

        while (count($paires) < 3 + $difficulte) {
            $n = $hasard->getInt(6, $maximum);

            if ($hasard->getInt(0, 1) === 0) {
                [$carte, $resultat] = ["le double de {$n}", (string) (2 * $n)];
            } else {
                $n += $n % 2;
                [$carte, $resultat] = ["la moitié de {$n}", (string) intdiv($n, 2)];
            }

            if (isset($vus[$carte]) || isset($vus[$resultat])) {
                continue;
            }

            $vus[$carte] = $vus[$resultat] = true;
            $paires[] = [$carte, $resultat];
        }

        return new ExerciceGenere(
            'paires',
            $difficulte,
            ['consigne' => 'Memory des doubles et des moitiés : retrouve chaque calcul et son résultat.', 'paires' => $paires],
            [],
            implode(' ; ', array_map(fn (array $paire): string => "{$paire[0]} = {$paire[1]}", $paires)).'.',
            'Le double, c’est ajouter le nombre à lui-même ; la moitié, c’est partager en deux.',
        );
    }
}
