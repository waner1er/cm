<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Procédures de calcul mental.
 *
 * 1 : ajouter ou enlever 8, 9 ou 19 — 2 : × dizaines ou centaines, × 4, × 5
 * — 3 : ajouter ou enlever 18, 28, 29, 38 ou 39, × 8, distributivité.
 */
class AstucesCalculMental extends GenerateurCalcul
{
    public static function notion(): string
    {
        return 'maths-astuces-calcul-mental';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        return match ($difficulte) {
            1 => $this->presqueDizaine($hasard, $difficulte, $this->choisir($hasard, [8, 9, 19])),
            2 => match ($hasard->getInt(1, 3)) {
                1 => $this->foisDizaines($hasard, $difficulte),
                2 => $this->foisQuatre($hasard, $difficulte),
                default => $this->foisCinq($hasard, $difficulte),
            },
            default => match ($hasard->getInt(1, 3)) {
                1 => $this->presqueDizaine($hasard, $difficulte, $this->choisir($hasard, [18, 28, 29, 38, 39])),
                2 => $this->foisHuit($hasard, $difficulte),
                default => $this->distributivite($hasard, $difficulte),
            },
        };
    }

    /**
     * Ajouter ou enlever un nombre proche d'une dizaine : on passe par la dizaine puis on corrige.
     */
    private function presqueDizaine(Randomizer $hasard, int $difficulte, int $ecart): ExerciceGenere
    {
        $dizaine = (intdiv($ecart, 10) + 1) * 10;
        $correction = $dizaine - $ecart;
        $ajouter = $this->pileOuFace($hasard);
        $nombre = $ajouter ? $hasard->getInt(21, 199) : $hasard->getInt($ecart + 11, 199);

        if ($ajouter) {
            $intermediaire = $nombre + $dizaine;
            $resultat = $intermediaire - $correction;
            $explication = "{$nombre} + {$dizaine} = {$intermediaire}, puis {$intermediaire} − {$correction} = {$resultat}.";
            $indice = "Ajouter {$ecart}, c'est ajouter {$dizaine} puis enlever {$correction}.";
        } else {
            $intermediaire = $nombre - $dizaine;
            $resultat = $intermediaire + $correction;
            $explication = "{$nombre} − {$dizaine} = {$intermediaire}, puis {$intermediaire} + {$correction} = {$resultat}.";
            $indice = "Enlever {$ecart}, c'est enlever {$dizaine} puis ajouter {$correction}.";
        }

        return $this->saisie($difficulte, "Combien font {$nombre} ".($ajouter ? '+' : '−')." {$ecart} ?", (string) $resultat, $explication, $indice);
    }

    private function foisDizaines(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $a = $hasard->getInt(2, 9);
        $chiffre = $hasard->getInt(2, 9);
        $puissance = $this->choisir($hasard, [10, 100]);
        $b = $chiffre * $puissance;
        $resultat = $a * $b;

        return $this->saisie(
            $difficulte,
            "Combien font {$a} × {$b} ?",
            $this->n($resultat),
            "{$a} × {$chiffre} = ".($a * $chiffre).", donc {$a} × {$b} = ".$this->n($resultat).'.',
            "Calcule d'abord {$a} × {$chiffre}, puis multiplie par {$puissance}.",
        );
    }

    private function foisQuatre(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $nombre = $hasard->getInt(11, 50);
        $double = $nombre * 2;

        return $this->saisie(
            $difficulte,
            "Combien font {$nombre} × 4 ?",
            (string) ($nombre * 4),
            "Le double de {$nombre} est {$double}, et le double de {$double} est ".($nombre * 4).'.',
            'Multiplier par 4, c\'est prendre le double du double.',
        );
    }

    private function foisCinq(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $nombre = $hasard->getInt(11, 99);
        $dix = $nombre * 10;

        return $this->saisie(
            $difficulte,
            "Combien font {$nombre} × 5 ?",
            (string) ($nombre * 5),
            "{$nombre} × 10 = {$dix}, et la moitié de {$dix} est ".($nombre * 5).'.',
            'Multiplier par 5, c\'est multiplier par 10 puis prendre la moitié.',
        );
    }

    private function foisHuit(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $nombre = $hasard->getInt(11, 30);
        $doubles = [$nombre * 2, $nombre * 4, $nombre * 8];

        return $this->saisie(
            $difficulte,
            "Combien font {$nombre} × 8 ?",
            (string) $doubles[2],
            "On double trois fois : {$nombre} → {$doubles[0]} → {$doubles[1]} → {$doubles[2]}.",
            'Multiplier par 8, c\'est doubler trois fois de suite.',
        );
    }

    private function distributivite(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $unites = $hasard->getInt(1, 9);
        $dizaines = $this->choisir($hasard, [10, 20]);
        $a = $dizaines + $unites;
        $b = $hasard->getInt(3, 9);
        $resultat = $a * $b;

        return $this->saisie(
            $difficulte,
            "Combien font {$a} × {$b} ?",
            (string) $resultat,
            "{$dizaines} × {$b} = ".($dizaines * $b)." et {$unites} × {$b} = ".($unites * $b).", donc {$a} × {$b} = {$resultat}.",
            "{$a} × {$b}, c'est {$dizaines} × {$b} + {$unites} × {$b}.",
        );
    }
}
