<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;

/**
 * Affirmation à juger.
 *
 * payload : { affirmation }   solution : { valeur: bool }   réponse : { valeur: bool }
 */
class VraiFaux implements ExerciseType
{
    public static function slug(): string
    {
        return 'vrai_faux';
    }

    public static function libelle(): string
    {
        return 'Vrai ou faux';
    }

    public function rules(): array
    {
        return [
            'payload.affirmation' => ['required', 'string', 'max:500'],
            'solution.valeur' => ['required', 'boolean'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        return [];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $attendu = (bool) $solution['valeur'];

        if (filter_var($answer['valeur'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === $attendu) {
            return GradeResult::juste();
        }

        return GradeResult::faux('C’était '.($attendu ? 'vrai' : 'faux').'.');
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return filter_var($answer['valeur'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== null;
    }

    public function reglesReponse(): array
    {
        return ['valeur' => ['nullable']];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        return match (filter_var($answer['valeur'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)) {
            true => 'Vrai',
            false => 'Faux',
            null => '—',
        };
    }

    public function component(): string
    {
        return 'exercices.vrai-faux';
    }
}
