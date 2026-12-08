<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Memory des tables de multiplication (type `paires`), et bulles « résultats de la table de n ».
 *
 * 1 : tables de 2 à 5 — 2 : tables de 6 à 9 — 3 : divisions associées.
 */
class PairesTables implements Generateur
{
    public function notion(): string
    {
        return 'maths-faits-numeriques';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        return $hasard->getInt(0, 1) === 0 ? $this->memory($difficulte, $hasard) : $this->bulles($difficulte, $hasard);
    }

    private function memory(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $paires = [];
        $resultats = [];

        while (count($paires) < 3 + $difficulte) {
            [$a, $b] = [$difficulte === 1 ? $hasard->getInt(2, 5) : $hasard->getInt(6, 9), $hasard->getInt(2, 10)];
            $produit = $a * $b;

            if (isset($resultats[$produit])) {
                continue;
            }

            $resultats[$produit] = true;
            $paires[] = $difficulte === 3 ? ["{$produit} : {$a}", (string) $b] : ["{$a} × {$b}", (string) $produit];
        }

        $cartes = array_merge(...$paires);

        if (count($cartes) !== count(array_unique($cartes))) {
            return $this->memory($difficulte, $hasard);
        }

        return new ExerciceGenere(
            'paires',
            $difficulte,
            ['consigne' => 'Memory des tables : retrouve chaque calcul et son résultat.', 'paires' => $paires],
            [],
            implode(' ; ', array_map(fn (array $paire): string => "{$paire[0]} = {$paire[1]}", $paires)).'.',
        );
    }

    private function bulles(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $table = $difficulte === 1 ? $hasard->getInt(2, 5) : $hasard->getInt(6, 9);
        $bonnes = array_slice($hasard->shuffleArray(array_map(fn (int $f): int => $table * $f, range(2, 10))), 0, 2 + $difficulte);
        $pieges = [];

        while (count($pieges) < 2 + $difficulte) {
            $nombre = $hasard->getInt(10, $table * 10 + 5);

            if ($nombre % $table !== 0) {
                $pieges[$nombre] = true;
            }
        }

        $bulles = $hasard->shuffleArray(array_map(strval(...), [...$bonnes, ...array_keys($pieges)]));

        return new ExerciceGenere(
            'bulles',
            $difficulte,
            ['consigne' => "Touche tous les résultats de la table de {$table}.", 'bulles' => $bulles],
            ['bonnes' => array_values(array_keys(array_filter($bulles, fn (string $bulle): bool => (int) $bulle % $table === 0)))],
            "Table de {$table} : ".implode(', ', array_map(fn (int $f): int => $table * $f, range(1, 10))).'.',
        );
    }
}
