<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Ordre de grandeur d'un produit, en QCM : quel nombre rond est le plus proche du résultat ?
 * Les pièges sont dix fois trop grands, dix fois trop petits ou loin de plusieurs crans.
 *
 * 1 : un chiffre × deux chiffres, à la dizaine — 2 : un chiffre × trois chiffres, à la centaine —
 * 3 : deux chiffres × deux chiffres, à la centaine.
 */
class OrdreDeGrandeur extends GenerateurCalcul
{
    public function notion(): string
    {
        return 'maths-estimer-parentheses';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        [$a, $b, $pas] = match ($difficulte) {
            1 => [$hasard->getInt(2, 9), $hasard->getInt(12, 98), 10],
            2 => [$hasard->getInt(2, 9), $hasard->getInt(110, 980), 100],
            default => [$hasard->getInt(12, 49), $hasard->getInt(12, 49), 100],
        };
        if ($b % 10 === 0) {
            $b++;
        }

        $exact = $a * $b;
        $bonne = (int) (round($exact / $pas) * $pas);
        $pieges = array_filter(
            [$bonne * 10, intdiv($bonne, 10), $bonne + 3 * $pas, $bonne - 3 * $pas, $bonne + 5 * $pas],
            fn (int $piege): bool => $piege > 0 && abs($piege - $exact) > 2 * $pas,
        );

        return $this->qcm(
            $hasard,
            $difficulte,
            "Le plus proche de {$a} × {$b} ?",
            $this->n($bonne),
            array_map(fn (int $piege): string => $this->n($piege), $pieges),
            "{$a} × {$b} = {$this->n($exact)}, c'est environ {$this->n($bonne)}.",
            $difficulte === 3 ? 'Arrondis chaque nombre à la dizaine, puis multiplie.' : "Arrondis {$b} puis multiplie par {$a}.",
        );
    }
}
