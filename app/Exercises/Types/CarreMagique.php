<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;

/**
 * Carré magique 3 × 3 : compléter les cases vides pour que chaque ligne, chaque colonne
 * et chaque diagonale ait la même somme. Toute grille magique qui garde les nombres donnés est acceptée.
 *
 * payload : { consigne, grille: [9 nombres ou null] }   solution : { grille: [9 nombres] }
 * réponse : { cases: { index: nombre } }
 */
class CarreMagique implements ExerciseType
{
    private const ALIGNEMENTS = [[0, 1, 2], [3, 4, 5], [6, 7, 8], [0, 3, 6], [1, 4, 7], [2, 5, 8], [0, 4, 8], [2, 4, 6]];

    public static function slug(): string
    {
        return 'carre_magique';
    }

    public static function libelle(): string
    {
        return 'Carré magique';
    }

    /**
     * @param  list<int|null>  $grille
     */
    public static function estMagique(array $grille): bool
    {
        if (in_array(null, $grille, true)) {
            return false;
        }

        $sommes = array_map(fn (array $ligne): int => array_sum(array_map(fn (int $i): int => (int) $grille[$i], $ligne)), self::ALIGNEMENTS);

        return count(array_unique($sommes)) === 1;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<int>
     */
    public static function vides(array $payload): array
    {
        return array_keys(array_filter($payload['grille'], fn (mixed $valeur): bool => $valeur === null));
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.grille' => ['required', 'array', 'size:9'],
            'payload.grille.*' => ['present', 'nullable', 'integer', 'min:0', 'max:999'],
            'solution.grille' => ['required', 'array', 'size:9'],
            'solution.grille.*' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $erreurs = self::estMagique(array_map(intval(...), $solution['grille'])) ? [] : ['La grille de la solution n’est pas magique.'];

        foreach ($payload['grille'] as $i => $valeur) {
            if ($valeur !== null && (int) $valeur !== (int) $solution['grille'][$i]) {
                $erreurs[] = 'La case '.($i + 1).' donnée ne correspond pas à la solution.';
            }
        }

        if (self::vides($payload) === []) {
            $erreurs[] = 'Il faut au moins une case vide.';
        }

        return $erreurs;
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $grille = self::grilleDeLaReponse($payload, $answer);

        if (self::estMagique($grille)) {
            return GradeResult::juste();
        }

        $vides = self::vides($payload);
        $justes = count(array_filter($vides, fn (int $i): bool => $grille[$i] === (int) $solution['grille'][$i]));
        $somme = array_sum(array_slice(array_map(intval(...), $solution['grille']), 0, 3));

        return GradeResult::partiel($justes / count($vides), "Chaque ligne, chaque colonne et chaque diagonale doit faire {$somme}.");
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $answer
     * @return list<int|null>
     */
    public static function grilleDeLaReponse(array $payload, array $answer): array
    {
        $cases = (array) ($answer['cases'] ?? []);

        return array_map(
            fn (int $i): ?int => $payload['grille'][$i] !== null
                ? (int) $payload['grille'][$i]
                : (is_numeric($cases[$i] ?? null) ? (int) $cases[$i] : null),
            range(0, 8),
        );
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return ! in_array(null, self::grilleDeLaReponse($payload, $answer), true);
    }

    public function reglesReponse(): array
    {
        return [
            'cases' => ['nullable', 'array'],
            'cases.*' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        return implode(' | ', array_map(
            fn (array $ligne): string => implode(' ', array_map(fn (?int $valeur): string => $valeur === null ? '?' : (string) $valeur, $ligne)),
            array_chunk(self::grilleDeLaReponse($payload, $answer), 3),
        ));
    }

    public function component(): string
    {
        return 'exercices.carre-magique';
    }
}
