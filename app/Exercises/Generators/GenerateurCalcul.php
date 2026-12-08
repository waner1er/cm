<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Outils communs aux générateurs de calcul : fabrique des saisies courtes, QCM, textes à trous et opérations posées.
 */
abstract class GenerateurCalcul implements Generateur
{
    protected function saisie(int $difficulte, string $question, string $reponse, string $explication, ?string $indice = null): ExerciceGenere
    {
        return new ExerciceGenere('saisie_courte', $difficulte, ['question' => $question], ['reponses' => [$reponse]], $explication, $indice);
    }

    /**
     * QCM à trois choix : la bonne réponse et deux pièges distincts, dans un ordre tiré au hasard.
     *
     * @param  list<string>  $pieges  Au moins deux valeurs différentes de la bonne réponse.
     */
    protected function qcm(Randomizer $hasard, int $difficulte, string $question, string $bonne, array $pieges, string $explication, ?string $indice = null): ExerciceGenere
    {
        $pieges = array_values(array_unique(array_filter($pieges, fn (string $piege): bool => $piege !== $bonne)));
        $choix = $hasard->shuffleArray([$bonne, ...array_slice($hasard->shuffleArray($pieges), 0, 2)]);

        return new ExerciceGenere(
            'qcm',
            $difficulte,
            ['question' => $question, 'choix' => $choix],
            ['index' => array_search($bonne, $choix, true)],
            $explication,
            $indice,
        );
    }

    /**
     * Vrai ou faux : une affirmation et sa valeur.
     */
    protected function vraiFaux(int $difficulte, string $affirmation, bool $vraie, string $explication, ?string $indice = null): ExerciceGenere
    {
        return new ExerciceGenere('vrai_faux', $difficulte, ['affirmation' => $affirmation], ['valeur' => $vraie], $explication, $indice);
    }

    /**
     * Opération à poser en colonnes, corrigée case par case (`calcul_pose`).
     */
    protected function pose(int $difficulte, string $operation, string $a, string $b, string $resultat, string $explication, string $indice, bool $virguleAPlacer = false): ExerciceGenere
    {
        return new ExerciceGenere(
            'calcul_pose',
            $difficulte,
            ['consigne' => 'Pose et calcule.', 'operation' => $operation, 'operandes' => [$a, $b], ...($virguleAPlacer ? ['virgule_a_placer' => true] : [])],
            ['resultat' => $resultat],
            $explication,
            $indice,
        );
    }

    /**
     * @param  list<string>  $trous  Réponse attendue de chaque trou, dans l'ordre.
     */
    protected function texteATrous(int $difficulte, string $consigne, string $texte, array $trous, string $explication, ?string $indice = null): ExerciceGenere
    {
        return new ExerciceGenere(
            'texte_a_trous',
            $difficulte,
            ['consigne' => $consigne, 'texte' => $texte],
            ['trous' => array_map(fn (string $trou): array => [$trou], $trous)],
            $explication,
            $indice,
        );
    }

    /**
     * @template T
     *
     * @param  list<T>  $valeurs
     * @return T
     */
    protected function choisir(Randomizer $hasard, array $valeurs): mixed
    {
        return $valeurs[$hasard->getInt(0, count($valeurs) - 1)];
    }

    protected function pileOuFace(Randomizer $hasard): bool
    {
        return $hasard->getInt(0, 1) === 1;
    }

    protected function n(int $valeur, int $decimales = 0): string
    {
        return Nombre::ecrire($valeur, $decimales);
    }
}
