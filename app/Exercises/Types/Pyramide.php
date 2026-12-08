<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;

/**
 * Pyramide de briques : chaque brique vaut la somme des deux briques posées dessous.
 * `etages` va de la base (n briques) au sommet (1 brique) ; null = brique à trouver.
 *
 * payload : { consigne, etages: [[nombre|null, …], …] }   solution : { etages: [[nombre, …], …] }
 * réponse : { cases: { "etage-rang": nombre } }
 */
class Pyramide implements ExerciseType
{
    public static function slug(): string
    {
        return 'pyramide';
    }

    public static function libelle(): string
    {
        return 'Pyramide de briques';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<string> Clés « etage-rang » des briques à trouver.
     */
    public static function vides(array $payload): array
    {
        $vides = [];

        foreach ($payload['etages'] as $etage => $briques) {
            foreach ($briques as $rang => $valeur) {
                if ($valeur === null) {
                    $vides[] = "{$etage}-{$rang}";
                }
            }
        }

        return $vides;
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.etages' => ['required', 'array', 'min:2', 'max:5'],
            'payload.etages.*' => ['required', 'array'],
            'payload.etages.*.*' => ['present', 'nullable', 'integer', 'min:0', 'max:9999'],
            'solution.etages' => ['required', 'array'],
            'solution.etages.*' => ['required', 'array'],
            'solution.etages.*.*' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $base = count($payload['etages'][0]);
        $erreurs = [];

        foreach ($solution['etages'] as $etage => $briques) {
            if (count($briques) !== $base - $etage || count($payload['etages'][$etage] ?? []) !== $base - $etage) {
                return ["L’étage {$etage} doit avoir ".($base - $etage).' briques.'];
            }

            foreach ($briques as $rang => $valeur) {
                if ($etage > 0 && (int) $valeur !== (int) $solution['etages'][$etage - 1][$rang] + (int) $solution['etages'][$etage - 1][$rang + 1]) {
                    $erreurs[] = "La brique {$etage}-{$rang} n’est pas la somme des deux briques du dessous.";
                }

                $donnee = $payload['etages'][$etage][$rang];

                if ($donnee !== null && (int) $donnee !== (int) $valeur) {
                    $erreurs[] = "La brique {$etage}-{$rang} donnée ne correspond pas à la solution.";
                }
            }
        }

        if (count($solution['etages']) !== $base) {
            $erreurs[] = 'La pyramide doit monter jusqu’à une seule brique.';
        }

        if (self::vides($payload) === []) {
            $erreurs[] = 'Il faut au moins une brique à trouver.';
        }

        return $erreurs;
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $vides = self::vides($payload);
        $cases = (array) ($answer['cases'] ?? []);
        $fausses = array_filter($vides, function (string $cle) use ($cases, $solution): bool {
            [$etage, $rang] = array_map(intval(...), explode('-', $cle));

            return ! is_numeric($cases[$cle] ?? null) || (int) $cases[$cle] !== (int) $solution['etages'][$etage][$rang];
        });

        if ($fausses === []) {
            return GradeResult::juste();
        }

        return GradeResult::partiel(
            (count($vides) - count($fausses)) / count($vides),
            'Chaque brique vaut la somme des deux briques posées dessous.',
        );
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        $cases = (array) ($answer['cases'] ?? []);

        return array_filter(self::vides($payload), fn (string $cle): bool => ! is_numeric($cases[$cle] ?? null)) === [];
    }

    public function reglesReponse(): array
    {
        return [
            'cases' => ['nullable', 'array'],
            'cases.*' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        $cases = (array) ($answer['cases'] ?? []);

        return implode(', ', array_map(fn (string $cle): string => (string) ($cases[$cle] ?? '?'), self::vides($payload)));
    }

    public function component(): string
    {
        return 'exercices.pyramide';
    }
}
