<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Fabrique des exercices à manipuler pour les générateurs de maths : ranger (classement), bulles, memory (paires)
 * et placer sur une droite graduée (le funambule).
 */
trait FabriqueJeux
{
    /**
     * Éléments à remettre dans l'ordre, enregistrés dans le bon ordre : l'affichage les mélange
     * (`Melangeur`, jamais dans l'ordre enregistré), comme pour les exercices rédigés.
     *
     * @param  list<string>  $elements
     */
    private static function ranger(int $difficulte, string $consigne, array $elements, string $debut, string $fin, string $explication, ?string $indice = null): ExerciceGenere
    {
        return new ExerciceGenere(
            'classement',
            $difficulte,
            ['consigne' => $consigne, 'elements' => $elements, 'debut' => $debut, 'fin' => $fin],
            ['ordre' => array_keys($elements)],
            $explication,
            $indice,
        );
    }

    /**
     * Bulles à toucher : les bonnes et les pièges, mélangées.
     *
     * @param  list<string>  $bonnes
     * @param  list<string>  $pieges
     */
    private static function bulles(Randomizer $hasard, int $difficulte, string $consigne, array $bonnes, array $pieges, string $explication, ?string $indice = null): ExerciceGenere
    {
        $bulles = $hasard->shuffleArray([...$bonnes, ...$pieges]);

        return new ExerciceGenere(
            'bulles',
            $difficulte,
            ['consigne' => $consigne, 'bulles' => $bulles],
            ['bonnes' => array_values(array_keys(array_intersect($bulles, $bonnes)))],
            $explication,
            $indice,
        );
    }

    /**
     * Memory : chaque carte de gauche avec sa carte de droite.
     *
     * @param  list<array{0: string, 1: string}>  $paires
     */
    private static function memory(int $difficulte, string $consigne, array $paires): ExerciceGenere
    {
        return new ExerciceGenere(
            'paires',
            $difficulte,
            ['consigne' => $consigne, 'paires' => $paires],
            [],
            implode(' ; ', array_map(fn (array $paire): string => "{$paire[0]} = {$paire[1]}", $paires)).'.',
        );
    }

    /**
     * Le funambule : placer un nombre sur une droite graduée de `min` à `max`, graduée tous les `pas`.
     *
     * @param  list<int|float>  $etiquettes
     */
    private static function funambule(int $difficulte, string $consigne, float $min, float $max, float $pas, float $valeur, string $texte, array $etiquettes, string $explication, ?string $indice = null): ExerciceGenere
    {
        return new ExerciceGenere(
            'droite_graduee',
            $difficulte,
            ['consigne' => $consigne, 'min' => $min, 'max' => $max, 'pas' => $pas, 'etiquettes' => $etiquettes],
            ['valeur' => $valeur, 'tolerance' => round($pas / 4, 6), 'texte' => $texte],
            $explication,
            $indice,
        );
    }

    /**
     * Tire `$nombre` valeurs différentes avec `$tirer` (au plus 200 essais).
     *
     * @template T of int|string
     *
     * @param  callable(): T  $tirer
     * @param  list<T>  $exclues
     * @return list<T>
     */
    private static function differents(int $nombre, callable $tirer, array $exclues = []): array
    {
        $valeurs = [];

        for ($essai = 0; count($valeurs) < $nombre && $essai < 200; $essai++) {
            $valeur = $tirer();

            if (! in_array($valeur, $valeurs, true) && ! in_array($valeur, $exclues, true)) {
                $valeurs[] = $valeur;
            }
        }

        return $valeurs;
    }
}
