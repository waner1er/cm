<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Nombre manquant dans une égalité.
 *
 * 1 : compléments à 10 ou à 100 — 2 : addition ou soustraction à trou (jusqu'à 1 000)
 * — 3 : multiplication ou division à trou (tables).
 */
class EgalitesATrous extends GenerateurCalcul
{
    private const TROU = '…';

    public static function notion(): string
    {
        return 'maths-egalites-a-trous';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        return match ($difficulte) {
            1 => $this->complement($hasard, $difficulte),
            2 => $this->pileOuFace($hasard) ? $this->additionATrou($hasard, $difficulte) : $this->soustractionATrou($hasard, $difficulte),
            default => $this->pileOuFace($hasard) ? $this->multiplicationATrou($hasard, $difficulte) : $this->divisionATrou($hasard, $difficulte),
        };
    }

    private function complement(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $total = $this->choisir($hasard, [10, 100, 100]);
        $connu = $hasard->getInt(1, $total - 1);
        $manquant = $total - $connu;

        return $this->trou(
            $difficulte,
            $this->pileOuFace($hasard) ? "{$connu} + ".self::TROU." = {$total}" : self::TROU." + {$connu} = {$total}",
            $manquant,
            "{$connu} + {$manquant} = {$total}.",
            "Combien faut-il ajouter à {$connu} pour arriver à {$total} ?",
        );
    }

    private function additionATrou(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $connu = $hasard->getInt(12, 600);
        $manquant = $hasard->getInt(12, 999 - $connu);
        $total = $connu + $manquant;

        return $this->trou(
            $difficulte,
            "{$connu} + ".self::TROU." = {$total}",
            $manquant,
            "{$total} − {$connu} = {$manquant}, et on vérifie : {$connu} + {$manquant} = {$total}.",
            "Pour trouver le nombre manquant, calcule {$total} − {$connu}.",
        );
    }

    private function soustractionATrou(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $depart = $hasard->getInt(50, 999);
        $enleve = $hasard->getInt(11, $depart - 10);
        $reste = $depart - $enleve;

        if ($this->pileOuFace($hasard)) {
            return $this->trou(
                $difficulte,
                "{$depart} − ".self::TROU." = {$reste}",
                $enleve,
                "{$depart} − {$reste} = {$enleve}, et on vérifie : {$depart} − {$enleve} = {$reste}.",
                "Pour trouver le nombre manquant, calcule {$depart} − {$reste}.",
            );
        }

        return $this->trou(
            $difficulte,
            self::TROU." − {$enleve} = {$reste}",
            $depart,
            "{$reste} + {$enleve} = {$depart}, et on vérifie : {$depart} − {$enleve} = {$reste}.",
            "Pour trouver le nombre manquant, calcule {$reste} + {$enleve}.",
        );
    }

    private function multiplicationATrou(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $table = $hasard->getInt(2, 9);
        $manquant = $hasard->getInt(2, 10);
        $produit = $table * $manquant;

        return $this->trou(
            $difficulte,
            $this->pileOuFace($hasard) ? "{$table} × ".self::TROU." = {$produit}" : self::TROU." × {$table} = {$produit}",
            $manquant,
            "{$table} × {$manquant} = {$produit}.",
            "Dans la table de {$table}, quel nombre donne {$produit} ?",
        );
    }

    private function divisionATrou(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $diviseur = $hasard->getInt(2, 9);
        $quotient = $hasard->getInt(2, 10);
        $dividende = $diviseur * $quotient;

        return $this->trou(
            $difficulte,
            self::TROU." : {$diviseur} = {$quotient}",
            $dividende,
            "{$quotient} × {$diviseur} = {$dividende}, donc {$dividende} : {$diviseur} = {$quotient}.",
            "Pour trouver le nombre manquant, calcule {$quotient} × {$diviseur}.",
        );
    }

    private function trou(int $difficulte, string $egalite, int $manquant, string $explication, string $indice): ExerciceGenere
    {
        return $this->saisie($difficulte, "Trouve le nombre manquant : {$egalite}", (string) $manquant, $explication, $indice);
    }
}
