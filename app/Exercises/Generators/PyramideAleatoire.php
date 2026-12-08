<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Pyramide de briques : chaque brique vaut la somme des deux du dessous (type `pyramide`).
 * Les briques cachées sont choisies pour que la pyramide se résolve de proche en proche.
 *
 * 1 : base de 3 briques, on cherche le haut — 2 : base de 4, quelques briques du bas cachées — 3 : base de 4, plus de trous et de grands nombres.
 */
class PyramideAleatoire implements Generateur
{
    public function notion(): string
    {
        return 'maths-egalites-a-trous';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $taille = $difficulte === 1 ? 3 : 4;
        $base = array_map(fn (): int => $hasard->getInt(1, [1 => 10, 2 => 15, 3 => 40][$difficulte]), range(1, $taille));
        $etages = [$base];

        for ($e = 1; $e < $taille; $e++) {
            $etages[] = array_map(fn (int $r): int => $etages[$e - 1][$r] + $etages[$e - 1][$r + 1], range(0, $taille - $e - 1));
        }

        $cases = [];

        foreach ($etages as $e => $briques) {
            foreach (array_keys($briques) as $r) {
                $cases[] = [$e, $r];
            }
        }

        $voulues = [1 => 3, 2 => 5, 3 => 6][$difficulte];

        do {
            $cachees = $difficulte === 1
                ? array_values(array_filter($cases, fn (array $c): bool => $c[0] > 0))
                : array_slice($hasard->shuffleArray($cases), 0, $voulues);
        } while (! self::resoluble($taille, $cachees));

        $payload = $etages;

        foreach ($cachees as [$e, $r]) {
            $payload[$e][$r] = null;
        }

        return new ExerciceGenere(
            'pyramide',
            $difficulte,
            ['consigne' => 'Complète la pyramide : chaque brique vaut la somme des deux briques posées dessous.', 'etages' => $payload],
            ['etages' => $etages],
            'Pour une brique du bas, fais une soustraction : brique du dessus moins sa voisine.',
            'Commence par une brique dont tu connais les deux briques du dessous, ou le dessus et une voisine.',
        );
    }

    /**
     * Vrai si toutes les briques cachées se retrouvent de proche en proche (c = a + b, a = c − b).
     *
     * @param  list<array{0: int, 1: int}>  $cachees
     */
    private static function resoluble(int $taille, array $cachees): bool
    {
        $inconnues = array_fill_keys(array_map(fn (array $c): string => "{$c[0]}-{$c[1]}", $cachees), true);

        do {
            $progres = false;

            for ($e = 1; $e < $taille; $e++) {
                for ($r = 0; $r < $taille - $e; $r++) {
                    $trio = ["{$e}-{$r}", ($e - 1).'-'.$r, ($e - 1).'-'.($r + 1)];
                    $manquantes = array_values(array_filter($trio, fn (string $cle): bool => isset($inconnues[$cle])));

                    if (count($manquantes) === 1) {
                        unset($inconnues[$manquantes[0]]);
                        $progres = true;
                    }
                }
            }
        } while ($progres);

        return $inconnues === [];
    }
}
