<?php

namespace App\Support;

/**
 * Humeur du hamster qui accompagne chaque exercice. La valeur est le nom de la bande
 * d'animation (`public/images/hamster/{valeur}.webp`, 12 frames de 256 × 256).
 *
 * Le serveur choisit l'humeur liée aux réponses ; les humeurs liées au temps
 * (réflexion après un moment sans répondre, sommeil, réveil en sursaut) sont gérées par le navigateur.
 */
enum Humeur: string
{
    case Neutre = 'neutre';
    case Succes = 'succes';
    case Erreur = 'erreur';
    case GameOver = 'game-over';
    case Reflexion = 'reflexion';
    case Encouragement = 'encouragement';
    case Deception = 'deception';
    case Surprise = 'surprise';
    case Attente = 'attente';
    case Stress = 'stress';
    case Calme = 'calme';
    case Celebration = 'celebration';

    /**
     * Description pour les lecteurs d'écran.
     */
    public function description(): string
    {
        return match ($this) {
            self::Neutre => 'Le hamster attend ta réponse.',
            self::Succes => 'Le hamster lève les bras : bravo !',
            self::Erreur => 'Le hamster est vexé.',
            self::GameOver => 'Le hamster est K.O.',
            self::Reflexion => 'Le hamster réfléchit avec toi.',
            self::Encouragement => 'Le hamster t’encourage.',
            self::Deception => 'Le hamster est un peu triste.',
            self::Surprise => 'Le hamster est surpris.',
            self::Attente => 'Le hamster s’est endormi.',
            self::Stress => 'Le hamster est tout stressé.',
            self::Calme => 'Le hamster reprend son calme.',
            self::Celebration => 'Le hamster fait la fête !',
        };
    }

    /**
     * Humeur pendant une séance.
     *
     * - Question en cours : surpris si l'enfant valide sans répondre, pensif s'il a pris l'indice,
     *   « retour au calme » après une série d'erreurs, neutre sinon.
     * - Après correction : succès (fête à partir de 3 réussites de suite, ou en fin de séance très réussie),
     *   encouragement pour une réponse à moitié juste ; vexé à la 1re erreur, déçu à la 2e de suite,
     *   stressé à partir de la 3e ; K.O. si la dernière réponse est fausse et que la séance est sous la moyenne.
     *
     * @param  list<float>  $scores  Scores des réponses de la séance, dans l'ordre (la réponse corrigée en dernier).
     */
    public static function pourSeance(array $scores, bool $corrige, bool $indiceAffiche = false, bool $reponseManquante = false, bool $dernier = false): self
    {
        if (! $corrige) {
            return match (true) {
                $reponseManquante => self::Surprise,
                $indiceAffiche => self::Reflexion,
                self::finDeSerie($scores, fn (float $score): bool => $score <= 0.0) >= 2 => self::Calme,
                default => self::Neutre,
            };
        }

        $score = (float) end($scores);
        $moyenne = array_sum($scores) / max(1, count($scores));

        if ($score >= 1.0) {
            return self::finDeSerie($scores, fn (float $score): bool => $score >= 1.0) >= 3 || ($dernier && $moyenne >= 0.8)
                ? self::Celebration
                : self::Succes;
        }

        if ($score > 0.0) {
            return self::Encouragement;
        }

        if ($dernier && $moyenne < 0.5) {
            return self::GameOver;
        }

        return match (self::finDeSerie($scores, fn (float $score): bool => $score <= 0.0)) {
            1 => self::Erreur,
            2 => self::Deception,
            default => self::Stress,
        };
    }

    /**
     * Humeur sur le bilan d'une séance : jamais de K.O. ici, le bilan doit donner envie de rejouer.
     */
    public static function pourBilan(int $justes, int $total): self
    {
        $taux = $total > 0 ? $justes / $total : 0.0;

        return match (true) {
            $total > 0 && $justes === $total => self::Celebration,
            $taux >= 0.7 => self::Succes,
            $taux >= 0.4 => self::Encouragement,
            default => self::Calme,
        };
    }

    /**
     * Humeur sur l'écran « Ma progression » : la fête si des notions ont progressé cette semaine,
     * l'ennui (endormi) si aucune séance n'a été faite.
     */
    public static function pourProgression(int $seancesDeLaSemaine, int $notionsQuiOntProgresse): self
    {
        return match (true) {
            $notionsQuiOntProgresse > 0 => self::Celebration,
            $seancesDeLaSemaine > 0 => self::Encouragement,
            default => self::Attente,
        };
    }

    /**
     * Nombre de scores consécutifs, en partant de la fin, qui vérifient la condition.
     *
     * @param  list<float>  $scores
     * @param  callable(float): bool  $condition
     */
    private static function finDeSerie(array $scores, callable $condition): int
    {
        $serie = 0;

        foreach (array_reverse($scores) as $score) {
            if (! $condition((float) $score)) {
                break;
            }

            $serie++;
        }

        return $serie;
    }
}
