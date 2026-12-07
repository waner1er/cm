<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;
use App\Exercises\Normaliseur;

/**
 * Texte dont certains mots sont à compléter, marqués `___` dans l'ordre.
 *
 * payload : { consigne?, texte, choix?: [[string, …] | null, …] (liste déroulante par trou, facultative) }
 * solution : { trous: [[string, …], …] (réponses acceptées par trou), ignorer_accents?: bool }
 * réponse : { trous: [string, …] }
 */
class TexteATrous implements ExerciseType
{
    public const MARQUEUR = '___';

    public static function slug(): string
    {
        return 'texte_a_trous';
    }

    public static function libelle(): string
    {
        return 'Texte à trous';
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['nullable', 'string', 'max:300'],
            'payload.texte' => ['required', 'string', 'max:2000', 'regex:/'.self::MARQUEUR.'/'],
            'payload.choix' => ['sometimes', 'array'],
            'payload.choix.*' => ['nullable', 'array', 'min:2'],
            'payload.choix.*.*' => ['string', 'max:100'],
            'solution.trous' => ['required', 'array', 'min:1'],
            'solution.trous.*' => ['required', 'array', 'min:1'],
            'solution.trous.*.*' => ['required', 'string', 'max:100'],
            'solution.ignorer_accents' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Le texte découpé autour des trous : n trous donnent n + 1 morceaux.
     *
     * @return list<string>
     */
    public static function morceaux(string $texte): array
    {
        return explode(self::MARQUEUR, $texte);
    }

    public function coherence(array $payload, array $solution): array
    {
        $nombreDeTrous = count(self::morceaux($payload['texte'])) - 1;
        $erreurs = [];

        if (count($solution['trous']) !== $nombreDeTrous) {
            $erreurs[] = "Le texte contient {$nombreDeTrous} trou(s) mais la solution en donne ".count($solution['trous']).'.';
        }

        if (isset($payload['choix']) && count($payload['choix']) !== $nombreDeTrous) {
            $erreurs[] = 'La liste des choix ne correspond pas au nombre de trous.';
        }

        foreach ($payload['choix'] ?? [] as $position => $choix) {
            foreach ($choix === null ? [] : $solution['trous'][$position] ?? [] as $acceptee) {
                if (! in_array($acceptee, $choix, true)) {
                    $erreurs[] = 'Trou '.($position + 1)." : « {$acceptee} » n'est pas dans la liste des choix.";
                }
            }
        }

        return $erreurs;
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $trous = $solution['trous'];
        $ignorerAccents = (bool) ($solution['ignorer_accents'] ?? false);
        $justes = 0;

        foreach ($trous as $position => $acceptees) {
            if (Normaliseur::correspond((string) ($answer['trous'][$position] ?? ''), $acceptees, $ignorerAccents)) {
                $justes++;
            }
        }

        $total = count($trous);

        if ($justes === $total) {
            return GradeResult::juste();
        }

        return GradeResult::partiel(
            $justes / $total,
            "{$justes} sur {$total}. Les réponses attendues : ".implode(', ', array_map(fn (array $acceptees): string => $acceptees[0], $trous)).'.',
        );
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        $nombreDeTrous = count(self::morceaux($payload['texte'])) - 1;

        for ($position = 0; $position < $nombreDeTrous; $position++) {
            if (trim((string) ($answer['trous'][$position] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    public function reglesReponse(): array
    {
        return [
            'trous' => ['nullable', 'array', 'max:30'],
            'trous.*' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        return isset($answer['trous']) ? implode(' · ', array_map(strval(...), $answer['trous'])) : '—';
    }

    public function component(): string
    {
        return 'exercices.texte-a-trous';
    }
}
