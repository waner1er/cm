<?php

namespace App\Exercises\Contracts;

use App\Exercises\GradeResult;

/**
 * Un type d'exercice : schéma de son contenu, correction et composant d'affichage.
 */
interface ExerciseType
{
    public static function slug(): string;

    /**
     * Libellé lisible par un parent.
     */
    public static function libelle(): string;

    /**
     * Règles de validation de `payload` et `solution` (clés préfixées `payload.` / `solution.`).
     *
     * @return array<string, mixed>
     */
    public function rules(): array;

    /**
     * Contrôles qui croisent payload et solution, après `rules()`.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $solution
     * @return list<string> Messages d'erreur (vide si cohérent).
     */
    public function coherence(array $payload, array $solution): array;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $solution
     * @param  array<string, mixed>  $answer
     */
    public function grade(array $payload, array $solution, array $answer): GradeResult;

    /**
     * Vrai quand l'enfant a donné une réponse complète (sinon on ne corrige pas).
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $answer
     */
    public function estRepondu(array $payload, array $answer): bool;

    /**
     * Composant Blade d'affichage (ex. `exercices.qcm` pour `<x-exercices.qcm>`).
     */
    public function component(): string;
}
