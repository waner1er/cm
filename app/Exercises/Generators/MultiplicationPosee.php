<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Multiplications posées en colonnes (`calcul_pose`), corrigées case par case.
 *
 * 1 : nombre × un chiffre — 2 : nombre × deux chiffres (produits partiels, sans 0 dans le multiplicateur)
 * — 3 : décimal × un chiffre, l'enfant place lui-même la virgule.
 */
class MultiplicationPosee extends GenerateurCalcul
{
    public static function notion(): string
    {
        return 'maths-multiplication-posee';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        return match ($difficulte) {
            1 => $this->parUnChiffre($hasard, $difficulte),
            2 => $this->parDeuxChiffres($hasard, $difficulte),
            default => $this->decimal($hasard, $difficulte),
        };
    }

    private function parUnChiffre(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $a = $hasard->getInt(12, 999);
        $b = $hasard->getInt(2, 9);

        return $this->pose(
            $difficulte,
            'multiplication',
            $this->n($a),
            (string) $b,
            $this->n($a * $b),
            "{$a} × {$b} = ".$this->n($a * $b).'.',
            "Pose l'opération : multiplie {$b} par chaque chiffre de {$a}, en commençant par les unités, sans oublier les retenues.",
        );
    }

    private function parDeuxChiffres(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $a = $hasard->getInt(12, 999);
        $unites = $hasard->getInt(1, 9);
        $dizaines = $hasard->getInt(1, 9) * 10;
        $b = $dizaines + $unites;
        $resultat = $this->n($a * $b);

        $explication = "{$a} × {$unites} = ".$this->n($a * $unites)." et {$a} × {$dizaines} = ".$this->n($a * $dizaines).', donc '
            .$this->n($a * $unites).' + '.$this->n($a * $dizaines)." = {$resultat}.";

        return $this->pose(
            $difficulte,
            'multiplication',
            $this->n($a),
            (string) $b,
            $resultat,
            $explication,
            "Multiplie d'abord par le chiffre des unités, puis par les dizaines (avec un zéro au bout), et additionne les deux lignes.",
        );
    }

    private function decimal(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $decimales = $hasard->getInt(1, 2);
        $sansVirgule = $hasard->getInt(11, 999);

        if ($sansVirgule % 10 === 0) {
            $sansVirgule++;
        }

        $b = $hasard->getInt(2, 9);
        $produit = $sansVirgule * $b;
        $a = $this->n($sansVirgule, $decimales);
        $resultat = $this->n($produit, $decimales);
        $chiffres = $decimales === 1 ? 'un chiffre' : 'deux chiffres';

        return $this->pose(
            $difficulte,
            'multiplication',
            $a,
            (string) $b,
            $resultat,
            "Sans la virgule : {$sansVirgule} × {$b} = ".$this->n($produit).". On remet la virgule pour avoir {$chiffres} après la virgule, comme dans {$a} : "
                .Nombre::ecrire($produit, $decimales, zerosFinaux: true).($resultat !== Nombre::ecrire($produit, $decimales, zerosFinaux: true) ? " = {$resultat}" : '').'.',
            'Calcule sans t\'occuper de la virgule, puis place-la : autant de chiffres après la virgule que dans le nombre décimal.',
            virguleAPlacer: true,
        );
    }
}
