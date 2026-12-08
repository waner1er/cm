<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Ranger des nombres entiers (type `classement`) du plus petit au plus grand.
 *
 * 1 : 4 nombres jusqu'à 9 999 — 2 : 4 nombres du même millier, jusqu'à 999 999 — 3 : 5 nombres écrits avec les mêmes chiffres.
 */
class RangerEntiers implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-comparer-entiers';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        if ($difficulte === 3) {
            $chiffres = $hasard->pickArrayKeys(array_fill(1, 9, true), 4);
            $chiffres[] = 0;
            $nombres = self::differents(5, function () use ($hasard, $chiffres): int {
                do {
                    $ordre = $hasard->shuffleArray($chiffres);
                } while ($ordre[0] === 0);

                return (int) implode('', $ordre);
            });
        } else {
            $base = $difficulte === 2 ? $hasard->getInt(10, 999) * 1000 : 0;
            $nombres = self::differents(4, fn (): int => $difficulte === 2 ? $base + $hasard->getInt(0, 999) : $hasard->getInt(100, 9999));
        }

        sort($nombres);
        $ecrits = array_map(fn (int $nombre): string => Nombre::ecrire($nombre), $nombres);

        return self::ranger(
            $difficulte,
            'Range les nombres du plus petit au plus grand.',
            $ecrits,
            'le plus petit',
            'le plus grand',
            implode(' < ', $ecrits).'.',
            'Compare d’abord le nombre de chiffres, puis les chiffres un par un, en partant de la gauche.',
        );
    }
}
