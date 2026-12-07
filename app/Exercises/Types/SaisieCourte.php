<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;
use App\Exercises\Normaliseur;

/**
 * Réponse tapée : un nombre, un mot, une courte expression.
 *
 * payload : { question, unite? }
 * solution : { reponses: [string, …] (acceptées), ignorer_accents?: bool }
 * réponse : { texte }
 */
class SaisieCourte implements ExerciseType
{
    public static function slug(): string
    {
        return 'saisie_courte';
    }

    public static function libelle(): string
    {
        return 'Réponse à taper';
    }

    public function rules(): array
    {
        return [
            'payload.question' => ['required', 'string', 'max:500'],
            'payload.unite' => ['nullable', 'string', 'max:20'],
            'solution.reponses' => ['required', 'array', 'min:1'],
            'solution.reponses.*' => ['required', 'string', 'max:100'],
            'solution.ignorer_accents' => ['sometimes', 'boolean'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        return [];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        if (Normaliseur::correspond((string) ($answer['texte'] ?? ''), $solution['reponses'], (bool) ($solution['ignorer_accents'] ?? false))) {
            return GradeResult::juste();
        }

        return GradeResult::faux('La réponse attendue était : '.$solution['reponses'][0].($payload['unite'] ?? null ? ' '.$payload['unite'] : '').'.');
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return trim((string) ($answer['texte'] ?? '')) !== '';
    }

    public function reglesReponse(): array
    {
        return ['texte' => ['nullable', 'string', 'max:200']];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        return filled($answer['texte'] ?? null) ? (string) $answer['texte'] : '—';
    }

    public function component(): string
    {
        return 'exercices.saisie-courte';
    }
}
