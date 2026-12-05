<?php

namespace App\Progression;

/**
 * Score de maîtrise d'une notion (0 à 100) : moyenne pondérée des dernières tentatives, les récentes comptent plus.
 *
 * Les FENETRE dernières tentatives ont un poids décroissant (FENETRE pour la plus récente, 1 pour la plus ancienne).
 * Une place vide de la fenêtre compte zéro : il faut plusieurs séances réussies pour atteindre la maîtrise
 * (une séance de 10 sans faute donne 74, « Acquis » ; deux donnent 100).
 */
class MasteryCalculator
{
    public const FENETRE = 20;

    /**
     * Part du score conservée quand l'enfant a affiché l'indice.
     */
    public const FACTEUR_INDICE = 0.7;

    /**
     * @param  list<array{score: float, indice: bool}>  $tentatives  de la plus récente à la plus ancienne
     */
    public function score(array $tentatives): int
    {
        $total = 0.0;

        foreach (array_slice($tentatives, 0, self::FENETRE) as $rang => $tentative) {
            $valeur = max(0.0, min(1.0, $tentative['score'])) * ($tentative['indice'] ? self::FACTEUR_INDICE : 1.0);
            $total += (self::FENETRE - $rang) * $valeur;
        }

        $sommeDesPoids = self::FENETRE * (self::FENETRE + 1) / 2;

        return (int) round(100 * $total / $sommeDesPoids);
    }

    /**
     * @param  list<array{score: float, indice: bool}>  $tentatives  de la plus récente à la plus ancienne
     */
    public function palier(array $tentatives): Palier
    {
        return Palier::depuisScore($this->score($tentatives));
    }
}
