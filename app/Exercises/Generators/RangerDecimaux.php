<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Ranger des nombres décimaux (type `classement`) du plus petit au plus grand.
 *
 * 1 : dixièmes, parties entières différentes — 2 : même partie entière, dixièmes et centièmes mêlés (2,5 et 2,45)
 * — 3 : 5 nombres très proches, jusqu'aux centièmes.
 */
class RangerDecimaux implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-comparer-decimaux';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $base = $hasard->getInt(1, 20) * 100;
        $nombres = match ($difficulte) {
            1 => self::differents(4, fn (): int => $hasard->getInt(1, 15) * 100 + $hasard->getInt(1, 9) * 10),
            2 => self::differents(4, fn (): int => $base + ($hasard->getInt(0, 1) === 1 ? $hasard->getInt(1, 9) * 10 : $hasard->getInt(1, 99))),
            default => self::differents(5, fn (): int => $base + $hasard->getInt(0, 30)),
        };

        sort($nombres);
        $ecrits = array_map(fn (int $centiemes): string => Nombre::ecrire($centiemes, 2), $nombres);

        return self::ranger(
            $difficulte,
            'Range les nombres du plus petit au plus grand.',
            $ecrits,
            'le plus petit',
            'le plus grand',
            implode(' < ', $ecrits).'.',
            'Compare les parties entières, puis les dixièmes, puis les centièmes : 2,5 = 2,50, donc 2,5 > 2,45.',
        );
    }
}
