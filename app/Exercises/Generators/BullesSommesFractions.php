<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Bulles des sommes de fractions (type `bulles`) : « Touche les sommes égales à 1 » (3/8 + 5/8).
 *
 * 1 : dénominateurs 2 à 6, somme 1 — 2 : dénominateurs 6 à 12, somme 1 — 3 : somme 2.
 */
class BullesSommesFractions implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-additionner-fractions';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $cible = $difficulte === 3 ? 2 : 1;
        $denominateur = $difficulte === 1 ? $hasard->getInt(3, 6) : $hasard->getInt(6, 12);
        $total = $cible * $denominateur;

        $premiers = self::differents(min(4, $total - 1), fn (): int => $hasard->getInt(1, $total - 1));
        $bonnes = array_map(fn (int $a): string => "{$a}/{$denominateur} + ".($total - $a)."/{$denominateur}", $premiers);
        $pieges = self::differents(4, function () use ($hasard, $denominateur, $total): string {
            do {
                [$a, $b] = [$hasard->getInt(1, $total), $hasard->getInt(1, $total)];
            } while ($a + $b === $total);

            return "{$a}/{$denominateur} + {$b}/{$denominateur}";
        }, $bonnes);

        return self::bulles(
            $hasard,
            $difficulte,
            "Touche les sommes égales à {$cible}.",
            $bonnes,
            $pieges,
            "{$cible} = {$total}/{$denominateur} : les numérateurs doivent faire {$total}.",
            "On ajoute les numérateurs, le dénominateur ne change pas. Et {$cible} = {$total}/{$denominateur}.",
        );
    }
}
