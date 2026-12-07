<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;

/**
 * Relier chaque élément de gauche à un élément de droite (mot ↔ définition, anglais ↔ français…).
 * La colonne de droite peut contenir des intrus.
 *
 * payload : { consigne, gauche: [string, …], droite: [string, …] }
 * solution : { paires: [index à droite de chaque élément de gauche] }
 * réponse : { paires: { n° à gauche: index à droite | null } }
 */
class Appariement implements ExerciseType
{
    public static function slug(): string
    {
        return 'appariement';
    }

    public static function libelle(): string
    {
        return 'Appariement (relier)';
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.gauche' => ['required', 'array', 'min:2', 'max:8'],
            'payload.gauche.*' => ['required', 'string', 'max:80', 'distinct'],
            'payload.droite' => ['required', 'array', 'min:2', 'max:10'],
            'payload.droite.*' => ['required', 'string', 'max:120', 'distinct'],
            'solution.paires' => ['required', 'array'],
            'solution.paires.*' => ['required', 'integer', 'min:0', 'distinct'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $erreurs = [];

        if (count($solution['paires']) !== count($payload['gauche'])) {
            $erreurs[] = 'Il faut une paire pour chacun des '.count($payload['gauche']).' éléments de gauche.';
        }

        foreach ($solution['paires'] as $droite) {
            if (! array_key_exists((int) $droite, $payload['droite'])) {
                $erreurs[] = "La paire désigne l'élément de droite n° {$droite}, qui n'existe pas.";
            }
        }

        return $erreurs;
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $erreurs = [];

        foreach ($solution['paires'] as $gauche => $droite) {
            $donnee = $answer['paires'][$gauche] ?? null;

            if ($donnee === null || (int) $donnee !== (int) $droite) {
                $erreurs[] = $payload['gauche'][$gauche].' → '.$payload['droite'][$droite];
            }
        }

        $total = count($solution['paires']);
        $justes = $total - count($erreurs);

        if ($erreurs === []) {
            return GradeResult::juste();
        }

        return GradeResult::partiel($justes / $total, "{$justes} sur {$total}. À retenir : ".implode(' ; ', $erreurs).'.');
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        $choisis = [];

        foreach (array_keys($payload['gauche']) as $gauche) {
            $droite = $answer['paires'][$gauche] ?? null;

            if ($droite === null || ! array_key_exists((int) $droite, $payload['droite'])) {
                return false;
            }

            $choisis[] = (int) $droite;
        }

        return count(array_unique($choisis)) === count($choisis);
    }

    public function reglesReponse(): array
    {
        return [
            'paires' => ['nullable', 'array', 'max:8'],
            'paires.*' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        $paires = [];

        foreach ($payload['gauche'] as $gauche => $texte) {
            $droite = $answer['paires'][$gauche] ?? null;
            $paires[] = $texte.' → '.($droite === null ? '…' : ($payload['droite'][(int) $droite] ?? '?'));
        }

        return empty($answer['paires']) ? '—' : implode(' · ', $paires);
    }

    public function component(): string
    {
        return 'exercices.appariement';
    }
}
