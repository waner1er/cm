<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;
use Illuminate\Validation\Rule;

/**
 * Le compte est bon : combiner les nombres deux à deux (+, −, ×, :) pour atteindre la cible.
 * Chaque résultat remplace les deux nombres utilisés ; un nombre ne sert qu'une fois.
 * Seuls les résultats entiers et positifs sont permis. Toute suite de calculs qui atteint la cible est acceptée.
 *
 * payload : { consigne, nombres: [nombre, …], cible }   solution : { etapes: [[a, op, b], …] }
 * réponse : { etapes: [[a, op, b], …] }
 */
class CompteEstBon implements ExerciseType
{
    public const OPERATIONS = ['+', '−', '×', ':'];

    public static function slug(): string
    {
        return 'compte_est_bon';
    }

    public static function libelle(): string
    {
        return 'Le compte est bon';
    }

    public static function calculer(int $a, string $operation, int $b): ?int
    {
        return match ($operation) {
            '+' => $a + $b,
            '−' => $a > $b ? $a - $b : null,
            '×' => $a * $b,
            ':' => $b > 0 && $a % $b === 0 ? intdiv($a, $b) : null,
            default => null,
        };
    }

    /**
     * Rejoue les calculs : nombres encore disponibles, ou null si un calcul est impossible.
     *
     * @param  list<int>  $nombres
     * @param  list<mixed>  $etapes
     * @return list<int>|null
     */
    public static function rejouer(array $nombres, array $etapes): ?array
    {
        foreach ($etapes as $etape) {
            if (! is_array($etape) || count($etape) !== 3) {
                return null;
            }

            [$a, $operation, $b] = [(int) $etape[0], (string) $etape[1], (int) $etape[2]];
            $ia = array_search($a, $nombres, true);

            if ($ia === false) {
                return null;
            }

            unset($nombres[$ia]);
            $ib = array_search($b, $nombres, true);
            $resultat = self::calculer($a, $operation, $b);

            if ($ib === false || $resultat === null) {
                return null;
            }

            unset($nombres[$ib]);
            $nombres = [...array_values($nombres), $resultat];
        }

        return array_values($nombres);
    }

    /**
     * « 5 × 4 = 20 ; 20 + 3 = 23 ».
     *
     * @param  list<array{0: int, 1: string, 2: int}>  $etapes
     */
    public static function lisible(array $etapes): string
    {
        return implode(' ; ', array_map(
            fn (array $etape): string => "{$etape[0]} {$etape[1]} {$etape[2]} = ".self::calculer((int) $etape[0], $etape[1], (int) $etape[2]),
            $etapes,
        ));
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.nombres' => ['required', 'array', 'min:2', 'max:6'],
            'payload.nombres.*' => ['required', 'integer', 'min:1', 'max:100'],
            'payload.cible' => ['required', 'integer', 'min:1', 'max:1000'],
            'solution.etapes' => ['required', 'array', 'min:1'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $restants = self::rejouer(array_map(intval(...), $payload['nombres']), $solution['etapes']);

        return $restants !== null && in_array((int) $payload['cible'], $restants, true)
            ? []
            : ['Les calculs de la solution n’atteignent pas la cible.'];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $restants = self::rejouer(array_map(intval(...), $payload['nombres']), array_values((array) ($answer['etapes'] ?? [])));

        if ($restants !== null && in_array((int) $payload['cible'], $restants, true)) {
            return GradeResult::juste();
        }

        return GradeResult::faux('Une solution : '.self::lisible($solution['etapes']).'.');
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return ! empty($answer['etapes']);
    }

    public function reglesReponse(): array
    {
        return [
            'etapes' => ['nullable', 'array', 'max:6'],
            'etapes.*' => ['array', 'size:3'],
            'etapes.*.0' => ['integer', 'min:0'],
            'etapes.*.1' => [Rule::in(self::OPERATIONS)],
            'etapes.*.2' => ['integer', 'min:0'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        $etapes = array_values((array) ($answer['etapes'] ?? []));

        return self::rejouer(array_map(intval(...), $payload['nombres']), $etapes) === null || $etapes === [] ? '—' : self::lisible($etapes);
    }

    public function component(): string
    {
        return 'exercices.compte-est-bon';
    }
}
