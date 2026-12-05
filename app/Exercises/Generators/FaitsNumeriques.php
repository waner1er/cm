<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Tables de multiplication, divisions associées, écriture décimale des fractions usuelles.
 *
 * 1 : tables de 2, 3, 4, 5 et 10 — 2 : tables de 6 à 9 — 3 : divisions exactes ou fractions usuelles.
 */
class FaitsNumeriques extends GenerateurCalcul
{
    /**
     * Fractions usuelles : numérateur, dénominateur, nom, valeur en centièmes, indice.
     *
     * @var list<array{int, int, string, int, string}>
     */
    private const FRACTIONS = [
        [1, 2, 'un demi', 50, 'Pense à la moitié de 1 € : combien de centimes ?'],
        [1, 4, 'un quart', 25, 'Pense au quart de 1 € (100 centimes).'],
        [3, 4, 'trois quarts', 75, 'Pense aux trois quarts de 1 € (100 centimes).'],
        [1, 10, 'un dixième', 10, 'Un dixième s\'écrit au premier rang après la virgule.'],
        [1, 100, 'un centième', 1, 'Un centième s\'écrit au deuxième rang après la virgule.'],
        [3, 2, 'trois demis', 150, '3/2, c\'est 1 + 1/2.'],
    ];

    public static function notion(): string
    {
        return 'maths-faits-numeriques';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        return match ($difficulte) {
            1 => $this->produit($hasard, $difficulte, $this->choisir($hasard, [2, 3, 4, 5, 10])),
            2 => $this->produit($hasard, $difficulte, $hasard->getInt(6, 9)),
            default => $this->pileOuFace($hasard) ? $this->division($hasard, $difficulte) : $this->fraction($hasard, $difficulte),
        };
    }

    private function produit(Randomizer $hasard, int $difficulte, int $table): ExerciceGenere
    {
        $facteur = $hasard->getInt(2, 10);
        [$a, $b] = $this->pileOuFace($hasard) ? [$table, $facteur] : [$facteur, $table];
        $resultat = $a * $b;

        $question = "Combien font {$a} × {$b} ?";
        $explication = "{$a} × {$b} = {$resultat}.";
        $indice = "Table de {$table} : tu connais {$table} × ".($facteur - 1).' = '.($table * ($facteur - 1)).", ajoute encore {$table}.";

        if ($hasard->getInt(1, 3) === 1) {
            $pieges = [(string) ($a * ($b + 1)), (string) (($a + 1) * $b), (string) ($a * ($b - 1)), (string) ($resultat + 1)];

            return $this->qcm($hasard, $difficulte, $question, (string) $resultat, $pieges, $explication, $indice);
        }

        return $this->saisie($difficulte, $question, (string) $resultat, $explication, $indice);
    }

    private function division(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        $diviseur = $hasard->getInt(2, 9);
        $quotient = $hasard->getInt(2, 10);
        $dividende = $diviseur * $quotient;

        return $this->saisie(
            $difficulte,
            "Combien font {$dividende} : {$diviseur} ?",
            (string) $quotient,
            "{$diviseur} × {$quotient} = {$dividende}, donc {$dividende} : {$diviseur} = {$quotient}.",
            "Dans la table de {$diviseur}, quel nombre donne {$dividende} ?",
        );
    }

    private function fraction(Randomizer $hasard, int $difficulte): ExerciceGenere
    {
        [$numerateur, $denominateur, $nom, $centiemes, $indice] = $this->choisir($hasard, self::FRACTIONS);
        $bonne = $this->n($centiemes, 2);

        $pieges = [
            "{$numerateur},{$denominateur}",
            ...array_map(fn (array $autre): string => $this->n($autre[3], 2), self::FRACTIONS),
        ];

        return $this->qcm(
            $hasard,
            $difficulte,
            "Quelle est l'écriture décimale de {$nom} ({$numerateur}/{$denominateur}) ?",
            $bonne,
            $pieges,
            "{$numerateur}/{$denominateur} = {$bonne}.",
            $indice,
        );
    }
}
