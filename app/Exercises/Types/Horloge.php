<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;
use Illuminate\Validation\Rule;

/**
 * Horloge à aiguilles. `lire` : l'horloge montre une heure, l'enfant l'affiche en chiffres.
 * `regler` : l'enfant place les aiguilles sur l'heure de la consigne. `calculer` : l'horloge montre
 * l'heure de départ, l'enfant affiche l'heure d'arrivée après `duree` minutes.
 * Une horloge à aiguilles ne distingue pas le matin du soir : on compare à 12 heures près.
 *
 * payload : { consigne, mode, heure? ("HH:MM", lire et calculer), duree? (minutes), pas (1 ou 5) }
 * solution : { heure: "HH:MM" }   réponse : { heure: "HH:MM" }
 */
class Horloge implements ExerciseType
{
    public static function slug(): string
    {
        return 'horloge';
    }

    public static function libelle(): string
    {
        return 'Horloge à aiguilles';
    }

    public static function minutes(string $heure): int
    {
        [$h, $m] = array_map(intval(...), explode(':', $heure) + [0, 0]);

        return $h * 60 + $m;
    }

    public static function format(int $minutes): string
    {
        $minutes = (($minutes % 1440) + 1440) % 1440;

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * « 7 h 05 ».
     */
    public static function ecrire(string $heure): string
    {
        $minutes = self::minutes($heure);

        return intdiv($minutes, 60)."\u{00A0}h\u{00A0}".str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT);
    }

    public function rules(): array
    {
        $format = ['regex:/^([01]\d|2[0-3]):[0-5]\d$/'];

        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.mode' => ['required', Rule::in(['lire', 'regler', 'calculer'])],
            'payload.heure' => ['required_unless:payload.mode,regler', 'string', ...$format],
            'payload.duree' => ['required_if:payload.mode,calculer', 'integer', 'min:1', 'max:720'],
            'payload.pas' => ['required', Rule::in([1, 5])],
            'solution.heure' => ['required', 'string', ...$format],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $attendue = match ($payload['mode']) {
            'lire' => self::minutes($payload['heure']),
            'calculer' => self::minutes($payload['heure']) + $payload['duree'],
            default => null,
        };

        if ($attendue !== null && ($attendue - self::minutes($solution['heure'])) % 720 !== 0) {
            return ['L’heure attendue devrait être '.self::ecrire(self::format($attendue)).'.'];
        }

        return self::minutes($solution['heure']) % $payload['pas'] === 0 ? [] : ['L’heure attendue ne tombe pas sur le pas des aiguilles.'];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $donnee = self::minutes((string) ($answer['heure'] ?? '00:00'));

        return ($donnee - self::minutes($solution['heure'])) % 720 === 0
            ? GradeResult::juste()
            : GradeResult::faux('Il fallait '.self::ecrire($solution['heure']).'.');
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return is_string($answer['heure'] ?? null) && preg_match('/^\d{2}:\d{2}$/', $answer['heure']) === 1;
    }

    public function reglesReponse(): array
    {
        return ['heure' => ['nullable', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/']];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        return isset($answer['heure']) ? self::ecrire($answer['heure']) : '—';
    }

    public function component(): string
    {
        return 'exercices.horloge';
    }
}
