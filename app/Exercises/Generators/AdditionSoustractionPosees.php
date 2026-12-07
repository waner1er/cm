<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Additions et soustractions posées en colonnes (`calcul_pose`), corrigées case par case.
 *
 * 1 : addition d'entiers — 2 : soustraction d'entiers — 3 : addition ou soustraction de décimaux.
 */
class AdditionSoustractionPosees extends GenerateurCalcul
{
    public static function notion(): string
    {
        return 'maths-addition-soustraction-posees';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        return match ($difficulte) {
            1 => $this->operation($difficulte, $hasard->getInt(100, 9999), $hasard->getInt(100, 999), true, 0,
                'Pose l\'opération en alignant les unités, puis commence par la droite.'),
            2 => $this->soustractionEntiers($hasard, $difficulte),
            default => $this->decimaux($hasard, $difficulte),
        };
    }

    private function soustractionEntiers(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $a = $hasard->getInt(1000, 9999);

        return $this->operation($difficulte, $a, $hasard->getInt(100, $a - 100), false, 0,
            'Pose l\'opération en alignant les unités. Quand le chiffre du haut est trop petit, n\'oublie pas la retenue.');
    }

    /**
     * Deux décimaux qui n'ont pas toujours le même nombre de chiffres après la virgule.
     */
    private function decimaux(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $a = $this->decimalEnCentiemes($hasard);
        $b = $this->decimalEnCentiemes($hasard);
        $ajouter = $this->pileOuFace($hasard);

        if (! $ajouter && $a <= $b) {
            [$a, $b] = [$b, $a];
        }

        if ($a === $b) {
            $ajouter = true;
        }

        return $this->operation($difficulte, $a, $b, $ajouter, 2,
            'Aligne les virgules les unes sous les autres. Si besoin, ajoute des zéros pour avoir autant de chiffres après la virgule.');
    }

    /**
     * Décimal à un ou deux chiffres après la virgule, en centièmes.
     */
    private function decimalEnCentiemes(Randomizer $hasard): int
    {
        return $this->pileOuFace($hasard)
            ? $hasard->getInt(11, 999) * 10
            : $hasard->getInt(101, 9999);
    }

    private function operation(int $difficulte, int $a, int $b, bool $ajouter, int $decimales, string $indice): ExerciceGenere
    {
        $resultat = $ajouter ? $a + $b : $a - $b;
        $calcul = $this->n($a, $decimales).($ajouter ? ' + ' : ' − ').$this->n($b, $decimales);

        return $this->pose(
            $difficulte,
            $ajouter ? 'addition' : 'soustraction',
            $this->n($a, $decimales),
            $this->n($b, $decimales),
            $this->n($resultat, $decimales),
            "{$calcul} = ".$this->n($resultat, $decimales).'.',
            $indice,
        );
    }
}
