<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;

/**
 * Lettres mélangées : l'enfant touche les lettres dans l'ordre pour reconstituer le mot.
 *
 * payload : { consigne, lettres: [lettre, …] }   solution : { mot }   réponse : { mot }
 */
class Lettres implements ExerciseType
{
    public static function slug(): string
    {
        return 'lettres';
    }

    public static function libelle(): string
    {
        return 'Lettres mélangées';
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.lettres' => ['required', 'array', 'min:2', 'max:14'],
            'payload.lettres.*' => ['required', 'string', 'size:1'],
            'solution.mot' => ['required', 'string', 'max:14'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function lettresTriees(string $mot): array
    {
        $lettres = mb_str_split(mb_strtolower($mot));
        sort($lettres);

        return $lettres;
    }

    public function coherence(array $payload, array $solution): array
    {
        $donnees = array_map(mb_strtolower(...), $payload['lettres']);
        sort($donnees);

        return $donnees === self::lettresTriees($solution['mot']) ? [] : ['Les lettres ne permettent pas d’écrire « '.$solution['mot'].' ».'];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        return mb_strtolower((string) ($answer['mot'] ?? '')) === mb_strtolower($solution['mot'])
            ? GradeResult::juste()
            : GradeResult::faux('Le mot était « '.$solution['mot'].' ».');
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return mb_strlen((string) ($answer['mot'] ?? '')) === count($payload['lettres']);
    }

    public function reglesReponse(): array
    {
        return ['mot' => ['nullable', 'string', 'max:14']];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        return filled($answer['mot'] ?? null) ? (string) $answer['mot'] : '—';
    }

    public function component(): string
    {
        return 'exercices.lettres';
    }
}
