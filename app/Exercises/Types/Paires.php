<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;

/**
 * Memory : les cartes sont retournées face cachée, l'enfant en retourne deux à la fois
 * pour retrouver chaque paire (mot ↔ traduction, date ↔ événement, calcul ↔ résultat).
 * Le jeu se déroule dans le navigateur ; la réponse est le nombre de coups une fois toutes les paires trouvées.
 *
 * payload : { consigne, paires: [[carte A, carte B], …] }   solution : {}   réponse : { coups }
 */
class Paires implements ExerciseType
{
    public static function slug(): string
    {
        return 'paires';
    }

    public static function libelle(): string
    {
        return 'Memory (paires)';
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.paires' => ['required', 'array', 'min:3', 'max:8'],
            'payload.paires.*' => ['required', 'array', 'size:2'],
            'payload.paires.*.*' => ['required', 'string', 'max:40'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $cartes = array_merge(...array_map(array_values(...), $payload['paires']));

        return count($cartes) === count(array_unique(array_map(mb_strtolower(...), $cartes)))
            ? []
            : ['Deux cartes portent le même texte : chaque carte doit être unique.'];
    }

    /**
     * Toutes les paires sont trouvées (sinon la réponse n'est pas complète) : le nombre de coups sert de retour.
     */
    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $paires = count($payload['paires']);
        $coups = (int) $answer['coups'];
        $appreciation = match (true) {
            $coups <= $paires + 1 => 'Quelle mémoire !',
            $coups <= 2 * $paires => 'Bien joué.',
            default => 'Rejoue pour faire moins de coups.',
        };

        return GradeResult::juste("Les {$paires} paires en {$coups} coups. {$appreciation}");
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return isset($answer['coups']) && (int) $answer['coups'] >= count($payload['paires']);
    }

    public function reglesReponse(): array
    {
        return ['coups' => ['nullable', 'integer', 'min:0', 'max:500']];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        return isset($answer['coups']) ? "Toutes les paires en {$answer['coups']} coups" : '—';
    }

    public function component(): string
    {
        return 'exercices.paires';
    }
}
