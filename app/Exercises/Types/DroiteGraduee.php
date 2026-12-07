<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;
use App\Exercises\Normaliseur;

/**
 * Droite graduée : placer un point (clic, glisser, flèches) ou lire l'abscisse d'un point.
 * Avec `periodes`, c'est une frise chronologique : des bandes colorées et nommées au-dessus de la droite.
 *
 * payload : { consigne, min, max, pas (écart entre deux graduations), etiquettes?: [nombres écrits sous la droite],
 *             precision? (aimant du point, `pas` par défaut), mode?: "placer" | "lire", point? (mode lire),
 *             periodes?: [{ nom, debut, fin }, …] }
 * solution : mode placer { valeur, tolerance? (0 par défaut), texte? (écriture de la valeur dans le retour, ex. « 3/4 ») }
 *            mode lire   { reponses: [string, …] }
 * réponse : mode placer { valeur } — mode lire { texte }
 */
class DroiteGraduee implements ExerciseType
{
    /**
     * Au-delà, la droite devient illisible sur une tablette.
     */
    public const GRADUATIONS_MAX = 50;

    public const EPSILON = 1e-9;

    public const PERIODES_MAX = 6;

    public static function slug(): string
    {
        return 'droite_graduee';
    }

    public static function libelle(): string
    {
        return 'Droite graduée';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function modeLire(array $payload): bool
    {
        return ($payload['mode'] ?? 'placer') === 'lire';
    }

    /**
     * Écriture d'une abscisse sous la droite : virgule décimale, pas de séparateur de milliers (années).
     */
    public static function ecrire(float $valeur): string
    {
        return str_replace('.', ',', rtrim(rtrim(number_format($valeur, 3, '.', ''), '0'), '.'));
    }

    /**
     * Abscisses des graduations, de `min` à `max`.
     *
     * @param  array<string, mixed>  $payload
     * @return list<float>
     */
    public static function graduations(array $payload): array
    {
        $nombre = (int) round(($payload['max'] - $payload['min']) / $payload['pas']);

        return array_map(fn (int $rang): float => round($payload['min'] + $rang * $payload['pas'], 6), range(0, $nombre));
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.min' => ['required', 'numeric'],
            'payload.max' => ['required', 'numeric', 'gt:payload.min'],
            'payload.pas' => ['required', 'numeric', 'gt:0'],
            'payload.precision' => ['nullable', 'numeric', 'gt:0'],
            'payload.etiquettes' => ['sometimes', 'array', 'max:20'],
            'payload.etiquettes.*' => ['numeric'],
            'payload.mode' => ['sometimes', 'in:placer,lire'],
            'payload.point' => ['required_if:payload.mode,lire', 'numeric'],
            'payload.periodes' => ['sometimes', 'array', 'max:'.self::PERIODES_MAX],
            'payload.periodes.*.nom' => ['required', 'string', 'max:40'],
            'payload.periodes.*.debut' => ['required', 'numeric'],
            'payload.periodes.*.fin' => ['required', 'numeric'],
            'solution.valeur' => ['required_unless:payload.mode,lire', 'numeric'],
            'solution.tolerance' => ['nullable', 'numeric', 'min:0'],
            'solution.texte' => ['nullable', 'string', 'max:20'],
            'solution.reponses' => ['required_if:payload.mode,lire', 'array', 'min:1'],
            'solution.reponses.*' => ['string', 'max:20'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $erreurs = [];
        $etendue = $payload['max'] - $payload['min'];
        $graduations = $etendue / $payload['pas'];

        if ($graduations > self::GRADUATIONS_MAX || abs($graduations - round($graduations)) > 1e-6) {
            $erreurs[] = 'La droite doit compter un nombre entier de graduations, au plus '.self::GRADUATIONS_MAX.'.';
        }

        $dansLaDroite = fn (float $valeur): bool => $valeur >= $payload['min'] - self::EPSILON && $valeur <= $payload['max'] + self::EPSILON;

        foreach ($payload['etiquettes'] ?? [] as $etiquette) {
            if (! $dansLaDroite((float) $etiquette)) {
                $erreurs[] = 'L’étiquette '.self::ecrire((float) $etiquette).' est hors de la droite.';
            }
        }

        foreach ($payload['periodes'] ?? [] as $periode) {
            if ($periode['fin'] <= $periode['debut'] || ! $dansLaDroite((float) $periode['debut']) || ! $dansLaDroite((float) $periode['fin'])) {
                $erreurs[] = 'La période « '.$periode['nom'].' » doit finir après son début et tenir dans la droite.';
            }
        }

        $cible = self::modeLire($payload) ? (float) $payload['point'] : (float) $solution['valeur'];

        if (! $dansLaDroite($cible)) {
            $erreurs[] = 'Le point '.self::ecrire($cible).' est hors de la droite.';
        }

        if (! self::modeLire($payload)) {
            $precision = (float) ($payload['precision'] ?? $payload['pas']);
            $rang = ($cible - $payload['min']) / $precision;

            if (abs($rang - round($rang)) * $precision > (float) ($solution['tolerance'] ?? 0) + self::EPSILON) {
                $erreurs[] = 'Avec l’aimant de '.self::ecrire($precision).', l’enfant ne peut pas placer le point en '.self::ecrire($cible).'.';
            }
        }

        return $erreurs;
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        if (self::modeLire($payload)) {
            return Normaliseur::correspond((string) ($answer['texte'] ?? ''), $solution['reponses'])
                ? GradeResult::juste()
                : GradeResult::faux('Le point était à '.$solution['reponses'][0].'.');
        }

        $attendue = (float) $solution['valeur'];
        $ecart = abs((float) ($answer['valeur'] ?? INF) - $attendue);

        if (is_numeric($answer['valeur'] ?? null) && $ecart <= (float) ($solution['tolerance'] ?? 0) + self::EPSILON) {
            return GradeResult::juste();
        }

        return GradeResult::faux('Le point devait être à '.($solution['texte'] ?? self::ecrire($attendue)).'.');
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        if (self::modeLire($payload)) {
            return trim((string) ($answer['texte'] ?? '')) !== '';
        }

        return is_numeric($answer['valeur'] ?? null);
    }

    public function reglesReponse(): array
    {
        return [
            'valeur' => ['nullable', 'numeric'],
            'texte' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        if (self::modeLire($payload)) {
            return filled($answer['texte'] ?? null) ? (string) $answer['texte'] : '—';
        }

        return is_numeric($answer['valeur'] ?? null) ? 'point placé en '.self::ecrire((float) $answer['valeur']) : '—';
    }

    public function component(): string
    {
        return 'exercices.droite-graduee';
    }
}
