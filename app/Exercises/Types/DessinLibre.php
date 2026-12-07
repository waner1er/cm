<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;

/**
 * Dessin libre sur une ardoise (perfect-freehand). Aucune correction automatique : le parent coche
 * la grille de critères (voir `Drawing::corriger`), et le dessin ne compte qu'après sa correction.
 *
 * payload : { consigne, criteres: [string, …] }   solution : {} (rien à comparer)
 * réponse : { image: "data:image/png;base64,…" } — rangée en PNG par la séance, jamais gardée dans la tentative.
 */
class DessinLibre implements ExerciseType
{
    /**
     * Taille de l'ardoise, en pixels (le PNG envoyé ne peut pas la dépasser).
     */
    public const LARGEUR = 800;

    public const HAUTEUR = 560;

    /**
     * Taille maximale du PNG reçu (en caractères base64).
     */
    public const TAILLE_MAX = 3_000_000;

    public const PREFIXE = 'data:image/png;base64,';

    public static function slug(): string
    {
        return 'dessin_libre';
    }

    public static function libelle(): string
    {
        return 'Dessin libre (corrigé par le parent)';
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.criteres' => ['required', 'array', 'min:1', 'max:6'],
            'payload.criteres.*' => ['required', 'string', 'max:120', 'distinct'],
            'solution' => ['present', 'array', 'max:0'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        return [];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        return new GradeResult(null, 0.0, 'Dessin envoyé ! Ton parent va le regarder, puis tu verras son retour dans « Mes dessins ».', needsReview: true);
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return self::png($answer) !== null;
    }

    public function reglesReponse(): array
    {
        return ['image' => ['nullable', 'string', 'max:'.self::TAILLE_MAX]];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        return 'Dessin';
    }

    public function component(): string
    {
        return 'exercices.dessin-libre';
    }

    /**
     * Le PNG envoyé par l'ardoise, décodé et vérifié (vraie image PNG, pas plus grande que l'ardoise).
     *
     * @param  array<string, mixed>  $answer
     */
    public static function png(array $answer): ?string
    {
        $image = $answer['image'] ?? null;

        if (! is_string($image) || ! str_starts_with($image, self::PREFIXE)) {
            return null;
        }

        $png = base64_decode(substr($image, strlen(self::PREFIXE)), true);
        $taille = $png === false || $png === '' ? false : @getimagesizefromstring($png);

        if ($taille === false || $taille[2] !== IMAGETYPE_PNG || $taille[0] > self::LARGEUR || $taille[1] > self::HAUTEUR) {
            return null;
        }

        return $png;
    }
}
