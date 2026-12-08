<?php

namespace App\Exercises\Generators;

use App\Exercises\Types\CompteEstBon;
use Random\Randomizer;

/**
 * Le compte est bon : la cible est construite à partir des nombres tirés, donc toujours atteignable.
 *
 * 1 : 3 nombres, 2 calculs (+, ×) — 2 : 4 nombres, 2 ou 3 calculs (+, −, ×) — 3 : 5 nombres, 3 calculs, avec divisions.
 */
class CompteEstBonAleatoire implements Generateur
{
    public function notion(): string
    {
        return 'maths-estimer-parentheses';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        [$quantite, $calculs, $operations] = match ($difficulte) {
            1 => [3, 2, ['+', '×']],
            2 => [4, $hasard->getInt(2, 3), ['+', '−', '×']],
            default => [5, 3, ['+', '−', '×', ':']],
        };
        $grands = [10, 25, 50];

        do {
            $nombres = array_map(fn (): int => $hasard->getInt(1, 10), range(1, $quantite));

            if ($difficulte > 1) {
                $nombres[0] = $grands[$hasard->getInt(0, 2)];
            }

            [$cible, $etapes] = $this->construire($nombres, $calculs, $operations, $hasard);
        } while ($cible === null || $cible < 10 || $cible > ($difficulte === 1 ? 100 : 999) || in_array($cible, $nombres, true));

        return new ExerciceGenere(
            'compte_est_bon',
            $difficulte,
            ['consigne' => "Le compte est bon : combine les nombres pour obtenir {$cible}. Chaque nombre sert une seule fois.", 'nombres' => $nombres, 'cible' => $cible],
            ['etapes' => $etapes],
            'Une solution : '.CompteEstBon::lisible($etapes).'.',
            'Cherche un produit proche de la cible, puis ajuste avec une addition ou une soustraction.',
        );
    }

    /**
     * @param  list<int>  $nombres
     * @param  list<string>  $operations
     * @return array{0: int|null, 1: list<array{0: int, 1: string, 2: int}>}
     */
    private function construire(array $nombres, int $calculs, array $operations, Randomizer $hasard): array
    {
        $disponibles = $nombres;
        $etapes = [];
        $dernier = null;

        for ($n = 0; $n < $calculs; $n++) {
            $disponibles = $hasard->shuffleArray($disponibles);
            // Le calcul suivant reprend le résultat précédent, pour que tout serve à atteindre la cible.
            $a = $dernier ?? array_pop($disponibles);

            if ($dernier !== null) {
                unset($disponibles[array_search($dernier, $disponibles, true)]);
                $disponibles = array_values($disponibles);
            }

            $b = array_pop($disponibles);

            if ($a === null || $b === null) {
                return [null, []];
            }

            $operation = $operations[$hasard->getInt(0, count($operations) - 1)];

            if ($operation === '−' && $a < $b || $operation === ':' && $a < $b) {
                [$a, $b] = [$b, $a];
            }

            $resultat = CompteEstBon::calculer($a, $operation, $b);

            if ($resultat === null || ($operation === '×' && ($a === 1 || $b === 1))) {
                return [null, []];
            }

            $etapes[] = [$a, $operation, $b];
            $disponibles[] = $resultat;
            $dernier = $resultat;
        }

        return [$dernier, $etapes];
    }
}
