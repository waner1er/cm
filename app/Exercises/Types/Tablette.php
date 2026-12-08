<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;
use Illuminate\Validation\Rule;

/**
 * Tablette : colorier une fraction d'une figure partagée en parts égales (tablette de chocolat,
 * disque, barre). Seul le nombre de parts coloriées compte ; les fractions égales sont acceptées.
 *
 * payload : { consigne, forme: rectangle|disque|barre, lignes?, colonnes? (rectangle), parts? (disque, barre) }
 * solution : { numerateur, denominateur }   réponse : { cases: [index, …] }
 */
class Tablette implements ExerciseType
{
    public static function slug(): string
    {
        return 'tablette';
    }

    public static function libelle(): string
    {
        return 'Tablette (colorier une fraction)';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function total(array $payload): int
    {
        return $payload['forme'] === 'rectangle'
            ? (int) $payload['lignes'] * (int) $payload['colonnes']
            : (int) $payload['parts'];
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.forme' => ['required', Rule::in(['rectangle', 'disque', 'barre'])],
            'payload.lignes' => ['required_if:payload.forme,rectangle', 'integer', 'min:1', 'max:6'],
            'payload.colonnes' => ['required_if:payload.forme,rectangle', 'integer', 'min:1', 'max:8'],
            'payload.parts' => ['required_unless:payload.forme,rectangle', 'integer', 'min:2', 'max:12'],
            'solution.numerateur' => ['required', 'integer', 'min:0'],
            'solution.denominateur' => ['required', 'integer', 'min:1'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $total = self::total($payload);
        $parts = $total * $solution['numerateur'] / $solution['denominateur'];

        if ($solution['numerateur'] > $solution['denominateur']) {
            return ['La fraction dépasse la figure entière.'];
        }

        return $parts == (int) $parts ? [] : ["On ne peut pas colorier {$solution['numerateur']}/{$solution['denominateur']} de {$total} parts."];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $total = self::total($payload);
        $coloriees = count(self::cases($answer));
        $attendues = intdiv($total * $solution['numerateur'], $solution['denominateur']);

        return $coloriees === $attendues
            ? GradeResult::juste()
            : GradeResult::faux("Tu as colorié {$coloriees} part".($coloriees > 1 ? 's' : '')." ; il fallait en colorier {$attendues} sur {$total}.");
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return list<int>
     */
    public static function cases(array $answer): array
    {
        return array_values(array_unique(array_map(intval(...), (array) ($answer['cases'] ?? []))));
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        $cases = self::cases($answer);

        return $cases !== [] && max($cases) < self::total($payload);
    }

    public function reglesReponse(): array
    {
        return [
            'cases' => ['nullable', 'array', 'max:48'],
            'cases.*' => ['integer', 'min:0', 'max:47'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        return count(self::cases($answer)).' part(s) coloriée(s) sur '.self::total($payload);
    }

    public function component(): string
    {
        return 'exercices.tablette';
    }
}
