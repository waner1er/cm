<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Le funambule (type `droite_graduee`) : placer une fraction, parfois plus grande que 1.
 *
 * 1 : demis, de 0 à 3 — 2 : quarts, de 0 à 3 — 3 : tiers ou cinquièmes, de 0 à 3.
 */
class FunambuleFractions implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-fractions-plus-grandes-que-1';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $denominateur = match ($difficulte) {
            1 => 2,
            2 => 4,
            default => [3, 5][$hasard->getInt(0, 1)],
        };

        do {
            $numerateur = $hasard->getInt(1, 3 * $denominateur - 1);
        } while ($numerateur % $denominateur === 0);

        $texte = "{$numerateur}/{$denominateur}";
        $entiers = intdiv($numerateur, $denominateur);

        return self::funambule(
            $difficulte,
            "Place {$texte} sur la droite graduée.",
            0,
            3,
            1 / $denominateur,
            round($numerateur / $denominateur, 6),
            $texte,
            [0, 1, 2, 3],
            "L’unité est partagée en {$denominateur} : {$texte}, c’est {$numerateur} parts, soit ".($entiers > 0 ? "{$entiers} et ".($numerateur % $denominateur)."/{$denominateur}." : 'moins que 1.'),
            "Compte les parts : entre 0 et 1, il y a {$denominateur} graduations.",
        );
    }
}
