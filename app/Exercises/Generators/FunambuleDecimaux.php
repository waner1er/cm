<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Le funambule (type `droite_graduee`) : placer un nombre décimal.
 *
 * 1 : de 0 à 2, de 0,1 en 0,1 — 2 : sur une unité, de 0,1 en 0,1 — 3 : sur un dixième, de 0,01 en 0,01.
 */
class FunambuleDecimaux implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-ecriture-a-virgule';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        // En centièmes, pour des calculs exacts.
        [$min, $pas, $graduations] = match ($difficulte) {
            1 => [0, 10, 20],
            2 => [$hasard->getInt(1, 9) * 100, 10, 10],
            default => [$hasard->getInt(10, 99) * 10, 1, 10],
        };
        $max = $min + $graduations * $pas;

        do {
            $valeur = $min + $pas * $hasard->getInt(1, $graduations - 1);
        } while ($valeur % 100 === 0);

        $texte = Nombre::ecrire($valeur, 2);
        $etiquettes = $difficulte === 1 ? [0, 1, 2] : [$min / 100, $max / 100];

        return self::funambule(
            $difficulte,
            "Place {$texte} sur la droite graduée.",
            $min / 100,
            $max / 100,
            $pas / 100,
            $valeur / 100,
            $texte,
            $etiquettes,
            'Chaque graduation vaut '.Nombre::ecrire($pas, 2).' : '.$texte.' est à '.(($valeur - $min) / $pas).' graduations de '.Nombre::ecrire($min, 2).'.',
            $pas === 1 ? 'Entre deux dixièmes, il y a 10 centièmes.' : 'Entre deux nombres entiers, il y a 10 dixièmes.',
        );
    }
}
