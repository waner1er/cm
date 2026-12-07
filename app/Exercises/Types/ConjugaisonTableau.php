<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;
use App\Exercises\Normaliseur;

/**
 * Tableau de conjugaison : une forme à écrire par personne, corrigée case par case.
 * Le pronom est affiché ; s'il est retapé (« je chante »), il est ignoré.
 *
 * payload : { consigne?, verbe (infinitif), temps (libellé : « présent »…), personnes: [« je », « tu », « il / elle / on »…] }
 * solution : { formes: [[formes acceptées], …] (une liste par personne), ignorer_accents?: bool }
 * réponse : { formes: [string, …] }
 */
class ConjugaisonTableau implements ExerciseType
{
    public static function slug(): string
    {
        return 'conjugaison_tableau';
    }

    public static function libelle(): string
    {
        return 'Tableau de conjugaison';
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['nullable', 'string', 'max:300'],
            'payload.verbe' => ['required', 'string', 'max:40'],
            'payload.temps' => ['required', 'string', 'max:40'],
            'payload.personnes' => ['required', 'array', 'min:1', 'max:6'],
            'payload.personnes.*' => ['required', 'string', 'max:30'],
            'solution.formes' => ['required', 'array'],
            'solution.formes.*' => ['required', 'array', 'min:1'],
            'solution.formes.*.*' => ['required', 'string', 'max:60'],
            'solution.ignorer_accents' => ['sometimes', 'boolean'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        return count($solution['formes']) === count($payload['personnes'])
            ? []
            : ['Il faut une liste de formes pour chacune des '.count($payload['personnes']).' personnes.'];
    }

    /**
     * Retire le pronom affiché s'il a été retapé : « je chante » → « chante », « j'aime » → « aime ».
     */
    public static function sansPronom(string $saisie, string $personne): string
    {
        $saisie = trim(str_replace("\u{2019}", "'", $saisie));

        foreach (array_map(trim(...), explode('/', $personne)) as $pronom) {
            $pronom = str_replace("\u{2019}", "'", $pronom);

            foreach (str_ends_with($pronom, "'") ? [$pronom, $pronom.' '] : [$pronom.' '] as $prefixe) {
                if ($pronom !== '' && mb_stripos($saisie, $prefixe) === 0) {
                    return trim(mb_substr($saisie, mb_strlen($prefixe)));
                }
            }
        }

        return $saisie;
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $ignorerAccents = (bool) ($solution['ignorer_accents'] ?? false);
        $erreurs = [];

        foreach ($solution['formes'] as $rang => $acceptees) {
            $personne = $payload['personnes'][$rang];
            $saisie = self::sansPronom((string) ($answer['formes'][$rang] ?? ''), $personne);

            if (! Normaliseur::correspond($saisie, $acceptees, $ignorerAccents)) {
                $erreurs[] = self::avecPronom($personne, $acceptees[0]);
            }
        }

        $total = count($solution['formes']);
        $justes = $total - count($erreurs);

        if ($erreurs === []) {
            return GradeResult::juste();
        }

        return GradeResult::partiel($justes / $total, "{$justes} sur {$total}. À retenir : ".implode(' ; ', $erreurs).'.');
    }

    /**
     * « je » + « aime » → « j'aime » quand le pronom affiché est élidé (« j' »).
     */
    public static function avecPronom(string $personne, string $forme): string
    {
        $pronom = trim(explode('/', $personne)[0]);

        return str_ends_with($pronom, "'") || str_ends_with($pronom, "\u{2019}") ? $pronom.$forme : $pronom.' '.$forme;
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        foreach (array_keys($payload['personnes']) as $rang) {
            if (trim((string) ($answer['formes'][$rang] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    public function reglesReponse(): array
    {
        return [
            'formes' => ['nullable', 'array', 'max:6'],
            'formes.*' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        if (empty($answer['formes'])) {
            return '—';
        }

        return implode(' · ', array_map(
            fn (string $personne, int $rang): string => self::avecPronom($personne, self::sansPronom((string) ($answer['formes'][$rang] ?? '…'), $personne)),
            $payload['personnes'],
            array_keys($payload['personnes']),
        ));
    }

    public function component(): string
    {
        return 'exercices.conjugaison-tableau';
    }
}
