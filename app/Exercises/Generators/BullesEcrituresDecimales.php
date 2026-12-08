<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Bulles des écritures égales (type `bulles`) : « Touche toutes les écritures égales à 0,7 » (7/10, 70/100, 0,70…).
 *
 * 1 : dixièmes plus petits que 1 — 2 : centièmes plus petits que 1 — 3 : nombres entre 1 et 10, au centième.
 */
class BullesEcrituresDecimales implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-fractions-decimales';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        // Valeur en centièmes.
        $valeur = match ($difficulte) {
            1 => $hasard->getInt(1, 9) * 10,
            2 => $hasard->getInt(1, 99),
            default => $hasard->getInt(101, 999),
        };

        if ($difficulte === 2 && $valeur % 10 === 0) {
            $valeur++;
        }

        // Candidates : [écriture, valeur en millièmes].
        $candidates = [
            ["{$valeur}/100", $valeur * 10],
            [($valeur * 10).'/1000', $valeur * 10],
            ["{$valeur}/10", $valeur * 100],
            ["{$valeur}/1000", $valeur],
            [Nombre::ecrire($valeur, 3), $valeur],
            [Nombre::ecrire($valeur * 10, 2), $valeur * 100],
        ];

        if ($valeur % 10 === 0) {
            $candidates[] = [($valeur / 10).'/10', $valeur * 10];
            $candidates[] = [Nombre::ecrire($valeur, 2, true), $valeur * 10];
            $candidates[] = [($valeur / 10).'/100', $valeur];
        }

        $cible = Nombre::ecrire($valeur, 2);
        $candidates = array_values(array_filter($candidates, fn (array $candidate): bool => $candidate[0] !== $cible));
        $bonnes = array_values(array_unique(array_column(array_filter($candidates, fn (array $candidate): bool => $candidate[1] === $valeur * 10), 0)));
        $pieges = array_values(array_diff(array_unique(array_column(array_filter($candidates, fn (array $candidate): bool => $candidate[1] !== $valeur * 10), 0)), $bonnes));

        return self::bulles(
            $hasard,
            $difficulte,
            "Touche toutes les écritures égales à {$cible}.",
            $bonnes,
            $pieges,
            "{$cible} = ".implode(' = ', $bonnes).'.',
            '1 dixième = 10 centièmes = 100 millièmes.',
        );
    }
}
