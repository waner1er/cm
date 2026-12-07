<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;

/**
 * Question à choix multiple, une seule bonne réponse.
 *
 * payload : { question, choix: [string, …] }   solution : { index }   réponse : { index }
 */
class Qcm implements ExerciseType
{
    public static function slug(): string
    {
        return 'qcm';
    }

    public static function libelle(): string
    {
        return 'QCM';
    }

    public function rules(): array
    {
        return [
            'payload.question' => ['required', 'string', 'max:500'],
            'payload.choix' => ['required', 'array', 'min:2', 'max:6'],
            'payload.choix.*' => ['required', 'string', 'max:200', 'distinct'],
            'solution.index' => ['required', 'integer', 'min:0'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        return array_key_exists((int) $solution['index'], $payload['choix'])
            ? []
            : ['La bonne réponse (index '.$solution['index'].') ne fait pas partie des choix.'];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $bonne = (int) $solution['index'];

        if (isset($answer['index']) && (int) $answer['index'] === $bonne) {
            return GradeResult::juste();
        }

        return GradeResult::faux('La bonne réponse était : '.$payload['choix'][$bonne].'.');
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return isset($answer['index']) && array_key_exists((int) $answer['index'], $payload['choix']);
    }

    public function reglesReponse(): array
    {
        return ['index' => ['nullable', 'integer']];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        return isset($answer['index']) ? (string) ($payload['choix'][(int) $answer['index']] ?? '—') : '—';
    }

    public function component(): string
    {
        return 'exercices.qcm';
    }
}
