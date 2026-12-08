<?php

namespace App\Exercises\Generators;

use App\Exercises\Types\Monnaie;
use Random\Randomizer;

/**
 * La caisse : payer un prix exact, puis rendre la monnaie (type `monnaie`).
 *
 * 1 : prix en euros entiers — 2 : prix avec centimes — 3 : rendre la monnaie, parfois en peu de pièces.
 */
class Caisse implements Generateur
{
    private const ARTICLES = ['une glace', 'un cahier', 'un ballon', 'une BD', 'un jeu de cartes', 'une trousse', 'un pot de peinture', 'un livre', 'une gourde', 'un puzzle', 'des crayons', 'un yoyo'];

    public function notion(): string
    {
        return 'maths-problemes-additifs';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $article = self::ARTICLES[$hasard->getInt(0, count(self::ARTICLES) - 1)];

        if ($difficulte === 1) {
            return $this->payer($difficulte, $article, 100 * $hasard->getInt(2, 19), [50, 100, 200, 500, 1000]);
        }

        if ($difficulte === 2) {
            return $this->payer($difficulte, $article, 10 * $hasard->getInt(11, 300), [10, 20, 50, 100, 200, 500, 1000, 2000]);
        }

        $prix = 5 * $hasard->getInt(20, 900);
        $donne = min(array_filter([500, 1000, 2000, 5000], fn (int $billet): bool => $billet > $prix));
        $pieces = [5, 10, 20, 50, 100, 200, 500, 1000, 2000];
        $montant = $donne - $prix;
        $maximum = $hasard->getInt(0, 1) === 1 ? Monnaie::minimum($montant, $pieces) : null;

        return new ExerciceGenere(
            'monnaie',
            $difficulte,
            [
                'consigne' => 'Un client achète '.$article.'. Il paie avec un billet. Rends-lui la monnaie'.($maximum ? ' avec le moins de pièces et billets possible' : '').'.',
                'mode' => 'rendre',
                'prix' => $prix,
                'donne' => $donne,
                'pieces' => $pieces,
                ...($maximum ? ['max_pieces' => $maximum] : []),
            ],
            ['montant' => $montant],
            Monnaie::ecrire($donne).' − '.Monnaie::ecrire($prix).' = '.Monnaie::ecrire($montant).'.',
            'Compte à partir du prix jusqu’au billet donné.',
        );
    }

    /**
     * @param  list<int>  $pieces
     */
    private function payer(int $difficulte, string $article, int $prix, array $pieces): ExerciceGenere
    {
        return new ExerciceGenere(
            'monnaie',
            $difficulte,
            ['consigne' => "Tu achètes {$article}. Paie le prix exact.", 'mode' => 'payer', 'prix' => $prix, 'pieces' => $pieces],
            ['montant' => $prix],
            'Il fallait poser '.Monnaie::ecrire($prix).'.',
            'Commence par les billets et les grosses pièces.',
        );
    }
}
