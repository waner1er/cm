<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Multiplications à poser (réponse tapée, en attendant le type `calcul_pose`).
 *
 * 1 : nombre × un chiffre — 2 : nombre × deux chiffres — 3 : décimal × un chiffre.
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

        return $this->saisie(
            $difficulte,
            "Calcule : {$a} × {$b}",
            $this->n($a * $b),
            "{$a} × {$b} = ".$this->n($a * $b).'.',
            "Pose l'opération : multiplie {$b} par chaque chiffre de {$a}, en commençant par les unités, sans oublier les retenues.",
        );
    }

    private function parDeuxChiffres(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $a = $hasard->getInt(12, 999);
        $b = $hasard->getInt(12, 99);
        $unites = $b % 10;
        $dizaines = $b - $unites;
        $resultat = $this->n($a * $b);

        $explication = $unites === 0
            ? "{$a} × ".intdiv($b, 10).' = '.$this->n($a * intdiv($b, 10)).", donc {$a} × {$b} = {$resultat}."
            : "{$a} × {$unites} = ".$this->n($a * $unites)." et {$a} × {$dizaines} = ".$this->n($a * $dizaines).', donc '
                .$this->n($a * $unites).' + '.$this->n($a * $dizaines)." = {$resultat}.";

        return $this->saisie(
            $difficulte,
            "Calcule : {$a} × {$b}",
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

        return $this->saisie(
            $difficulte,
            "Calcule : {$a} × {$b}",
            $resultat,
            "Sans la virgule : {$sansVirgule} × {$b} = ".$this->n($produit).". On remet la virgule pour avoir {$chiffres} après la virgule, comme dans {$a} : "
                .Nombre::ecrire($produit, $decimales, zerosFinaux: true).($resultat !== Nombre::ecrire($produit, $decimales, zerosFinaux: true) ? " = {$resultat}" : '').'.',
            'Calcule sans t\'occuper de la virgule, puis place-la : autant de chiffres après la virgule que dans le nombre décimal.',
        );
    }
}
