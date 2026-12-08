<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Memory des décompositions (type `paires`) : « 3 milliers 5 dizaines » ↔ « 3 050 », « 400 000 + 2 000 + 30 » ↔ « 402 030 ».
 *
 * 1 : 4 paires, en unités de numération, jusqu'à 9 999 — 2 : 5 paires, en sommes, jusqu'à 999 999 — 3 : 6 paires, avec des zéros.
 */
class PairesDecompositions implements Generateur
{
    use FabriqueJeux;

    private const UNITES = [1000 => ['millier', 'milliers'], 100 => ['centaine', 'centaines'], 10 => ['dizaine', 'dizaines'], 1 => ['unité', 'unités']];

    public function notion(): string
    {
        return 'maths-grands-nombres';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $nombres = self::differents(3 + $difficulte, function () use ($difficulte, $hasard): int {
            $rangs = $difficulte === 1 ? [1000, 100, 10, 1] : [100_000, 10_000, 1000, 100, 10, 1];
            $gardes = $hasard->pickArrayKeys($rangs, $difficulte === 3 ? 3 : 2);

            return array_sum(array_map(fn (int $cle): int => $rangs[$cle] * $hasard->getInt(1, 9), $gardes));
        });

        $paires = array_map(fn (int $nombre): array => [$difficulte === 1 ? self::enUnites($nombre) : self::enSomme($nombre), Nombre::ecrire($nombre)], $nombres);

        return self::memory($difficulte, 'Retrouve chaque nombre et sa décomposition.', $paires);
    }

    private static function enUnites(int $nombre): string
    {
        $morceaux = [];

        foreach (self::UNITES as $valeur => [$singulier, $pluriel]) {
            $chiffre = intdiv($nombre, $valeur) % 10;

            if ($chiffre > 0) {
                $morceaux[] = $chiffre.' '.($chiffre > 1 ? $pluriel : $singulier);
            }
        }

        return implode(' ', $morceaux);
    }

    private static function enSomme(int $nombre): string
    {
        $morceaux = [];

        foreach ([100_000, 10_000, 1000, 100, 10, 1] as $valeur) {
            $chiffre = intdiv($nombre, $valeur) % 10;

            if ($chiffre > 0) {
                $morceaux[] = Nombre::ecrire($chiffre * $valeur);
            }
        }

        return implode(' + ', $morceaux);
    }
}
