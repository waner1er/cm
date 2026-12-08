<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Le funambule (type `droite_graduee`) : placer un nombre jusqu'à 9 999.
 *
 * 1 : de 0 à 1 000, graduée de 100 en 100 — 2 : sur un millier, de 100 en 100 — 3 : sur une centaine, de 10 en 10.
 */
class FunambuleNombres implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-nombres-jusqua-9999';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        [$min, $pas] = match ($difficulte) {
            1 => [0, 100],
            2 => [$hasard->getInt(1, 8) * 1000, 100],
            default => [$hasard->getInt(10, 98) * 100, 10],
        };
        $max = $min + 10 * $pas;
        $valeur = $min + $pas * $hasard->getInt(1, 9);
        $texte = Nombre::ecrire($valeur);

        return self::funambule(
            $difficulte,
            "Place {$texte} sur la droite graduée.",
            $min,
            $max,
            $pas,
            $valeur,
            $texte,
            $difficulte === 1 ? [0, 500, 1000] : [$min, $max],
            "{$texte} est à ".(($valeur - $min) / $pas).' graduations de '.Nombre::ecrire($min).' : chaque graduation vaut '.Nombre::ecrire($pas).'.',
            'Cherche d’abord ce que vaut une graduation : l’écart entre les deux nombres écrits, divisé par 10.',
        );
    }
}
