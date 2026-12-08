<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Le funambule (type `droite_graduee`) : placer un grand nombre.
 *
 * 1 : de 0 à 1 000 000, de 100 000 en 100 000 — 2 : sur 100 000, de 10 000 en 10 000 — 3 : sur 10 000, de 1 000 en 1 000.
 */
class FunambuleGrandsNombres implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-grands-nombres';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        [$min, $pas] = match ($difficulte) {
            1 => [0, 100_000],
            2 => [$hasard->getInt(1, 8) * 100_000, 10_000],
            default => [$hasard->getInt(10, 98) * 10_000, 1_000],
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
            [$min, $max],
            'Chaque graduation vaut '.Nombre::ecrire($pas).' : '.$texte.' est à '.(($valeur - $min) / $pas).' graduations de '.Nombre::ecrire($min).'.',
            'Une graduation vaut l’écart entre les deux nombres écrits, divisé par 10.',
        );
    }
}
