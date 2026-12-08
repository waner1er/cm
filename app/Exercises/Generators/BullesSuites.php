<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Bulles d'une suite de nombres (type `bulles`) : « On part de 3 et on ajoute 7 : touche les nombres de la suite. »
 *
 * 1 : on ajoute 2, 5 ou 10 — 2 : 3, 4 ou 6 — 3 : 7, 8, 9, 11 ou 25.
 */
class BullesSuites implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-suites-programmes-de-calcul';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $pas = [1 => [2, 5, 10], 2 => [3, 4, 6], 3 => [7, 8, 9, 11, 25]][$difficulte];
        $pas = $pas[$hasard->getInt(0, count($pas) - 1)];
        $depart = $hasard->getInt(1, 20);
        $termes = array_map(fn (int $rang): int => $depart + $rang * $pas, range(1, 12));

        $bonnes = array_map(strval(...), array_slice($hasard->shuffleArray($termes), 0, 4));
        $pieges = self::differents(4, fn (): string => (string) ($termes[$hasard->getInt(0, 11)] + $hasard->getInt(1, $pas - 1) * ($pas > 2 && $hasard->getInt(0, 1) === 1 ? -1 : 1)), $bonnes);
        $pieges = array_values(array_filter($pieges, fn (string $nombre): bool => ! in_array((int) $nombre, $termes, true) && (int) $nombre > 0));

        return self::bulles(
            $hasard,
            $difficulte,
            "On part de {$depart} et on ajoute {$pas} à chaque fois. Touche les nombres de la suite.",
            $bonnes,
            $pieges,
            "La suite : {$depart}, ".implode(', ', array_slice($termes, 0, 12)).'…',
            "Un nombre de la suite, moins {$depart}, est dans la table de {$pas}.",
        );
    }
}
