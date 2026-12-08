<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Compléments en QCM : « 63 + ? = 100 ». Le piège classique (47 : chaque chiffre complété à 10) est proposé.
 *
 * 1 : à la dizaine supérieure, ou dizaines jusqu'à 100 — 2 : à 100 — 3 : centaines et dizaines jusqu'à 1 000.
 */
class ComplementsQcm extends GenerateurCalcul
{
    public function notion(): string
    {
        return 'maths-astuces-calcul-mental';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        [$depart, $cible] = match ($difficulte) {
            1 => $this->pileOuFace($hasard)
                ? [$n = $hasard->getInt(11, 89) + ($hasard->getInt(1, 9) === 5 ? 1 : 0), (intdiv($n, 10) + 1) * 10]
                : [10 * $hasard->getInt(1, 9), 100],
            2 => [$hasard->getInt(11, 89), 100],
            default => [10 * $hasard->getInt(11, 89), 1000],
        };

        if ($depart % 10 === 0 && $cible === (intdiv($depart, 10) + 1) * 10) {
            $cible = 100;
        }

        $bonne = $cible - $depart;
        $pas = $cible === 1000 ? 100 : 10;
        $pieges = [$bonne + $pas, $bonne - $pas, $bonne + ($cible === 1000 ? 10 : 1)];

        if ($cible === 100 && $depart % 10 !== 0) {
            $pieges[] = (10 - intdiv($depart, 10)) * 10 + (10 - $depart % 10);
        }

        return $this->qcm(
            $hasard,
            $difficulte,
            "{$this->n($depart)} + ? = {$this->n($cible)}",
            $this->n($bonne),
            array_map(fn (int $piege): string => $this->n($piege), array_filter($pieges, fn (int $piege): bool => $piege > 0 && $piege < $cible)),
            "{$this->n($depart)} + {$this->n($bonne)} = {$this->n($cible)}.",
            'Va d\'abord à la dizaine supérieure, puis compte les dizaines jusqu\'au but.',
        );
    }
}
