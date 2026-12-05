<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Calcul mental appuyé sur la numération.
 *
 * 1 : entier × 10, 100 ou 1 000 — 2 : ajouter ou enlever des unités, dizaines ou centaines sans retenue
 * — 3 : décimal × 10 ou : 10, ajouter ou enlever des dixièmes, centièmes ou unités sans retenue.
 */
class CalculMentalNumeration extends GenerateurCalcul
{
    /**
     * Nom des rangs (au singulier), selon le nombre de décimales du calcul.
     *
     * @var array<int, array<int, string>>
     */
    private const RANGS = [
        0 => [1 => 'unité', 10 => 'dizaine', 100 => 'centaine'],
        2 => [1 => 'centième', 10 => 'dixième', 100 => 'unité'],
    ];

    public static function notion(): string
    {
        return 'maths-calcul-mental-numeration';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        return match ($difficulte) {
            1 => $this->multiplierParPuissance($hasard, $difficulte),
            2 => $this->sansRetenue($hasard, $difficulte, $hasard->getInt(1000, 9999), 0),
            default => $this->pileOuFace($hasard)
                ? $this->decimalParDix($hasard, $difficulte)
                : $this->sansRetenue($hasard, $difficulte, $hasard->getInt(101, 9999), 2),
        };
    }

    private function multiplierParPuissance(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $zeros = $hasard->getInt(1, 3);
        $puissance = 10 ** $zeros;
        $nombre = $hasard->getInt(2, 999);
        $mot = $zeros === 1 ? 'un zéro' : ($zeros === 2 ? 'deux zéros' : 'trois zéros');

        return $this->saisie(
            $difficulte,
            'Combien font '.$this->n($nombre).' × '.$this->n($puissance).' ?',
            $this->n($nombre * $puissance),
            'Multiplier par '.$this->n($puissance).', c\'est rendre chaque chiffre '.$this->n($puissance).' fois plus grand : '.$this->n($nombre).' × '.$this->n($puissance).' = '.$this->n($nombre * $puissance).'.',
            "Chaque chiffre avance de {$zeros} rang".($zeros > 1 ? 's' : '')." vers la gauche : on écrit {$mot} à droite.",
        );
    }

    /**
     * Ajoute ou enlève quelques unités d'un rang sans changer les autres chiffres.
     *
     * @param  int  $nombre  En unités de 10^-$decimales.
     */
    private function sansRetenue(Randomizer $hasard, int $difficulte, int $nombre, int $decimales): ExerciceGenere
    {
        $rang = $this->choisir($hasard, [1, 10, 100]);
        $chiffre = intdiv($nombre, $rang) % 10;

        $ajouter = match ($chiffre) {
            0 => true,
            9 => false,
            default => $this->pileOuFace($hasard),
        };
        $quantite = $ajouter ? $hasard->getInt(1, 9 - $chiffre) : $hasard->getInt(1, $chiffre);
        $resultat = $ajouter ? $nombre + $quantite * $rang : $nombre - $quantite * $rang;

        $nomRang = self::RANGS[$decimales][$rang];
        $calcul = $this->n($nombre, $decimales).($ajouter ? ' + ' : ' − ').$this->n($quantite * $rang, $decimales);

        return $this->saisie(
            $difficulte,
            "Combien font {$calcul} ?",
            $this->n($resultat, $decimales),
            'On '.($ajouter ? 'ajoute' : 'enlève')." {$quantite} {$nomRang}".($quantite > 1 ? 's' : '')." : seul le chiffre des {$nomRang}s change. {$calcul} = ".$this->n($resultat, $decimales).'.',
            "Repère le chiffre des {$nomRang}s dans ".$this->n($nombre, $decimales).'.',
        );
    }

    private function decimalParDix(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $centiemes = $hasard->getInt(101, 9999);
        $nombre = $this->n($centiemes, 2);

        if ($this->pileOuFace($hasard)) {
            $resultat = $this->n($centiemes * 10, 2);

            return $this->saisie(
                $difficulte,
                "Combien font {$nombre} × 10 ?",
                $resultat,
                "Multiplier par 10, c'est rendre chaque chiffre 10 fois plus grand : il avance d'un rang vers la gauche. {$nombre} × 10 = {$resultat}.",
                'Le chiffre des dixièmes devient celui des unités.',
            );
        }

        $resultat = $this->n($centiemes, 3);

        return $this->saisie(
            $difficulte,
            "Combien font {$nombre} : 10 ?",
            $resultat,
            "Diviser par 10, c'est rendre chaque chiffre 10 fois plus petit : il recule d'un rang vers la droite. {$nombre} : 10 = {$resultat}.",
            'Le chiffre des unités devient celui des dixièmes.',
        );
    }
}
