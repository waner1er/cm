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
     * Règles de validation de la réponse envoyée par la séance (clés relatives à `reponse.`).
     * Seules les clés de premier niveau listées ici sont gardées dans la réponse.
     *
     * @return array<string, mixed>
     */
    public function reglesReponse(): array;

    /**
     * Réponse de l'enfant en clair, pour le suivi parent.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $answer
     */
    public function reponseLisible(array $payload, array $answer): string;

    /**
     * Composant Blade d'affichage (ex. `exercices.qcm` pour `<x-exercices.qcm>`).
     */
    public function component(): string;
}
