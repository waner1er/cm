<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Ranger des fractions (type `classement`) de la plus petite à la plus grande.
 *
 * 1 : même dénominateur — 2 : même numérateur — 3 : même dénominateur, avec le nombre 1 parmi elles.
 */
class RangerFractions implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-comparer-fractions';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        if ($difficulte === 2) {
            $numerateur = $hasard->getInt(1, 5);
            $denominateurs = self::differents(4, fn (): int => $hasard->getInt(2, 12), [$numerateur]);
            rsort($denominateurs);
            $elements = array_map(fn (int $denominateur): string => "{$numerateur}/{$denominateur}", $denominateurs);
            $indice = 'Même numérateur : plus on partage en beaucoup de parts, plus chaque part est petite.';
        } else {
            $denominateur = [4, 5, 6, 8, 10][$hasard->getInt(0, 4)];
            $numerateurs = self::differents($difficulte === 3 ? 4 : 4, fn (): int => $hasard->getInt(1, 2 * $denominateur), [$denominateur]);
            sort($numerateurs);
            $elements = array_map(fn (int $numerateur): string => "{$numerateur}/{$denominateur}", $numerateurs);

            if ($difficulte === 3) {
                $rang = count(array_filter($numerateurs, fn (int $numerateur): bool => $numerateur < $denominateur));
                array_splice($elements, $rang, 0, ['1']);
            }

            $indice = 'Même dénominateur : la plus grande fraction a le plus grand numérateur. Et 1 = '.$denominateur.'/'.$denominateur.'.';
        }

        return self::ranger($difficulte, 'Range les nombres du plus petit au plus grand.', $elements, 'le plus petit', 'le plus grand', implode(' < ', $elements).'.', $indice);
    }
}
