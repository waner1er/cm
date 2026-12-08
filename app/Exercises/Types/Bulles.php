<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;

/**
 * Bulles à toucher : toutes celles qui répondent à la consigne (« Touche tous les verbes »,
 * « Touche les multiples de 5 »). Une ou plusieurs bonnes bulles.
 *
 * payload : { consigne, bulles: [string, …] }   solution : { bonnes: [index, …] }   réponse : { choisies: [index, …] }
 */
class Bulles implements ExerciseType
{
    public static function slug(): string
    {
        return 'bulles';
    }

    public static function libelle(): string
    {
        return 'Bulles à toucher';
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.bulles' => ['required', 'array', 'min:3', 'max:16'],
            'payload.bulles.*' => ['required', 'string', 'max:40', 'distinct'],
            'solution.bonnes' => ['required', 'array', 'min:1'],
            'solution.bonnes.*' => ['integer', 'min:0', 'distinct'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $erreurs = [];

        foreach ($solution['bonnes'] as $index) {
            if (! array_key_exists((int) $index, $payload['bulles'])) {
                $erreurs[] = "La bonne bulle n° {$index} n'existe pas.";
            }
        }

        if (count($solution['bonnes']) >= count($payload['bulles'])) {
            $erreurs[] = 'Toutes les bulles sont bonnes : il faut au moins un piège.';
        }

        return $erreurs;
    }

    /**
     * Score : bonnes bulles touchées moins bulles touchées à tort, rapporté au nombre de bonnes bulles.
     */
    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $bonnes = array_map(intval(...), $solution['bonnes']);
        $choisies = self::choisies($answer);
        $oubliees = array_diff($bonnes, $choisies);
        $fausses = array_diff($choisies, $bonnes);

        if ($oubliees === [] && $fausses === []) {
            return GradeResult::juste();
        }

        $nom = fn (int $index): string => '« '.$payload['bulles'][$index].' »';
        $retours = [];

        if ($oubliees !== []) {
            $retours[] = 'Il fallait aussi toucher '.self::enumerer(array_map($nom, $oubliees)).'.';
        }

        if ($fausses !== []) {
            $retours[] = ucfirst(self::enumerer(array_map($nom, $fausses))).(count($fausses) > 1 ? ' ne conviennent pas.' : ' ne convient pas.');
        }

        $justes = count($bonnes) - count($oubliees);

        return GradeResult::partiel(($justes - count($fausses)) / count($bonnes), implode(' ', $retours));
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return list<int>
     */
    public static function choisies(array $answer): array
    {
        return array_values(array_unique(array_map(intval(...), (array) ($answer['choisies'] ?? []))));
    }

    /**
     * @param  list<string>  $mots
     */
    private static function enumerer(array $mots): string
    {
        $mots = array_values($mots);
        $dernier = array_pop($mots);

        return $mots === [] ? (string) $dernier : implode(', ', $mots).' et '.$dernier;
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        $choisies = self::choisies($answer);

        return $choisies !== [] && array_diff($choisies, array_keys($payload['bulles'])) === [];
    }

    public function reglesReponse(): array
    {
        return [
            'choisies' => ['nullable', 'array', 'max:16'],
            'choisies.*' => ['integer', 'min:0', 'max:15'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        $choisies = self::choisies($answer);

        return $choisies === [] ? '—' : implode(', ', array_map(fn (int $index): string => $payload['bulles'][$index] ?? '?', $choisies));
    }

    public function component(): string
    {
        return 'exercices.bulles';
    }
}
