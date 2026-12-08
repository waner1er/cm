<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Tables de multiplication en QCM, avec les pièges classiques (une ligne de trop ou de moins dans la table).
 *
 * 1 : tables de 2, 3, 4, 5 et 10 — 2 : tables de 6 à 9 — 3 : toutes les tables, pièges serrés.
 */
class TablesQcm extends GenerateurCalcul
{
    public function notion(): string
    {
        return 'maths-faits-numeriques';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $table = match ($difficulte) {
            1 => $this->choisir($hasard, [2, 3, 4, 5, 10]),
            2 => $hasard->getInt(6, 9),
            default => $hasard->getInt(3, 9),
        };
        $facteur = $hasard->getInt($difficulte === 3 ? 6 : 2, 10);
        [$a, $b] = $this->pileOuFace($hasard) ? [$table, $facteur] : [$facteur, $table];
        $resultat = $a * $b;
        $pieges = $difficulte === 3
            ? [$resultat + 1, $resultat - 1, $resultat + 2, $a * ($b + 1)]
            : [$a * ($b + 1), $a * ($b - 1), ($a + 1) * $b, $resultat + 10];

        return $this->qcm(
            $hasard,
            $difficulte,
            "{$a} × {$b} = ?",
            (string) $resultat,
            array_map(strval(...), array_filter($pieges, fn (int $piege): bool => $piege > 0)),
            "{$a} × {$b} = {$resultat}.",
            "Table de {$table} : compte de {$table} en {$table}.",
        );
    }
}
