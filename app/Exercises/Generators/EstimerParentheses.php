<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Calculs avec parenthèses et estimation d'un résultat.
 *
 * 1 : (a + b) × c — 2 : a − (b + c), a × (b + c), (a + b) × (c − d)
 * — 3 : choisir le nombre le plus proche du résultat sans poser l'opération.
 */
class EstimerParentheses extends GenerateurCalcul
{
    private const INDICE_PARENTHESES = 'Commence par le calcul entre parenthèses.';

    public static function notion(): string
    {
        return 'maths-estimer-parentheses';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        return match ($difficulte) {
            1 => $this->sommeFois($hasard, $difficulte),
            2 => match ($hasard->getInt(1, 3)) {
                1 => $this->moinsSomme($hasard, $difficulte),
                2 => $this->foisSomme($hasard, $difficulte),
                default => $this->deuxParentheses($hasard, $difficulte),
            },
            default => $this->pileOuFace($hasard) ? $this->estimerSomme($hasard, $difficulte) : $this->estimerProduit($hasard, $difficulte),
        };
    }

    private function sommeFois(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $a = $hasard->getInt(2, 12);
        $b = $hasard->getInt(2, 20 - $a);
        $c = $hasard->getInt(2, 9);
        $somme = $a + $b;

        return $this->saisie(
            $difficulte,
            "Calcule : ({$a} + {$b}) × {$c}",
            (string) ($somme * $c),
            "On calcule d'abord la parenthèse : {$a} + {$b} = {$somme}, puis {$somme} × {$c} = ".($somme * $c).'.',
            self::INDICE_PARENTHESES,
        );
    }

    private function moinsSomme(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $b = $hasard->getInt(5, 60);
        $c = $hasard->getInt(5, 60);
        $somme = $b + $c;
        $a = $hasard->getInt($somme + 1, 200);

        return $this->saisie(
            $difficulte,
            "Calcule : {$a} − ({$b} + {$c})",
            (string) ($a - $somme),
            "On calcule d'abord la parenthèse : {$b} + {$c} = {$somme}, puis {$a} − {$somme} = ".($a - $somme).'.',
            self::INDICE_PARENTHESES,
        );
    }

    private function foisSomme(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $a = $hasard->getInt(2, 9);
        $b = $hasard->getInt(2, 10);
        $c = $hasard->getInt(2, 10);
        $somme = $b + $c;

        return $this->saisie(
            $difficulte,
            "Calcule : {$a} × ({$b} + {$c})",
            (string) ($a * $somme),
            "On calcule d'abord la parenthèse : {$b} + {$c} = {$somme}, puis {$a} × {$somme} = ".($a * $somme).'.',
            self::INDICE_PARENTHESES,
        );
    }

    private function deuxParentheses(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $a = $hasard->getInt(2, 9);
        $b = $hasard->getInt(1, 9);
        $c = $hasard->getInt(4, 15);
        $d = $hasard->getInt(1, $c - 2);
        $somme = $a + $b;
        $difference = $c - $d;

        return $this->saisie(
            $difficulte,
            "Calcule : ({$a} + {$b}) × ({$c} − {$d})",
            (string) ($somme * $difference),
            "On calcule d'abord les parenthèses : {$a} + {$b} = {$somme} et {$c} − {$d} = {$difference}, puis {$somme} × {$difference} = ".($somme * $difference).'.',
            'Calcule chaque parenthèse, puis multiplie les deux résultats.',
        );
    }

    /**
     * Deux nombres proches de centaines : les choix sont espacés de 100, le bon est le plus proche du résultat exact.
     */
    private function estimerSomme(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $centainesA = $hasard->getInt(2, 8) * 100;
        $centainesB = $hasard->getInt(1, 9) * 100;
        $a = $centainesA + $this->petitEcart($hasard, 20);
        $b = $centainesB + $this->petitEcart($hasard, 20);
        $estimation = $centainesA + $centainesB;

        return $this->estimation(
            $hasard,
            $difficulte,
            $this->n($a).' + '.$this->n($b),
            $a + $b,
            [$estimation - 100, $estimation, $estimation + 100],
            $this->n($a).' est proche de '.$this->n($centainesA).' et '.$this->n($b).' est proche de '.$this->n($centainesB).' : '.$this->n($centainesA).' + '.$this->n($centainesB).' = '.$this->n($estimation).'.',
            'Arrondis chaque nombre à la centaine la plus proche.',
        );
    }

    /**
     * Deux nombres proches de dizaines : les choix sont espacés d'un facteur 10.
     */
    private function estimerProduit(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $dizainesA = $hasard->getInt(2, 9) * 10;
        $dizainesB = $hasard->getInt(2, 9) * 10;
        $a = $dizainesA + $this->petitEcart($hasard, 2);
        $b = $dizainesB + $this->petitEcart($hasard, 2);
        $estimation = $dizainesA * $dizainesB;

        return $this->estimation(
            $hasard,
            $difficulte,
            "{$a} × {$b}",
            $a * $b,
            [intdiv($estimation, 10), $estimation, $estimation * 10],
            "{$a} est proche de {$dizainesA} et {$b} est proche de {$dizainesB} : {$dizainesA} × {$dizainesB} = ".$this->n($estimation).'.',
            'Arrondis chaque nombre à la dizaine la plus proche.',
        );
    }

    /**
     * @param  list<int>  $choix
     */
    private function estimation(Randomizer $hasard, int $difficulte, string $calcul, int $exact, array $choix, string $explication, string $indice): ExerciceGenere
    {
        $plusProche = array_reduce($choix, fn (?int $meilleur, int $valeur): int => $meilleur === null || abs($valeur - $exact) < abs($meilleur - $exact) ? $valeur : $meilleur);
        $pieges = array_values(array_diff($choix, [$plusProche]));

        return $this->qcm(
            $hasard,
            $difficulte,
            "Sans poser l'opération, quel nombre est le plus proche de {$calcul} ?",
            $this->n($plusProche),
            array_map(fn (int $piege): string => $this->n($piege), $pieges),
            $explication.' Le résultat exact est '.$this->n($exact).'.',
            $indice,
        );
    }

    private function petitEcart(Randomizer $hasard, int $maximum): int
    {
        $ecart = $hasard->getInt(1, $maximum);

        return $this->pileOuFace($hasard) ? $ecart : -$ecart;
    }
}
