<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;
use App\Exercises\RegistreTypes;

/**
 * Texte court suivi de sous-questions (QCM, vrai/faux, réponse à taper), corrigées par leur propre type.
 * Le score est la moyenne des sous-questions.
 *
 * payload : { titre?, texte (paragraphes séparés par une ligne vide), source?, questions: [{ type, …payload du type }] }
 * solution : { questions: [solution du type, …] }
 * réponse : { questions: [réponse du type, …] }
 */
class LectureComprehension implements ExerciseType
{
    /**
     * Types autorisés pour une sous-question.
     */
    public const SOUS_TYPES = ['qcm' => Qcm::class, 'vrai_faux' => VraiFaux::class, 'saisie_courte' => SaisieCourte::class];

    public static function slug(): string
    {
        return 'lecture_comprehension';
    }

    public static function libelle(): string
    {
        return 'Lecture et compréhension';
    }

    /**
     * @param  array<string, mixed>  $question
     */
    public static function sousType(array $question): Qcm|VraiFaux|SaisieCourte
    {
        $classe = self::SOUS_TYPES[$question['type']];

        return new $classe;
    }

    /**
     * Payload de la sous-question sans sa clé `type`.
     *
     * @param  array<string, mixed>  $question
     * @return array<string, mixed>
     */
    public static function sousPayload(array $question): array
    {
        unset($question['type']);

        return $question;
    }

    public function rules(): array
    {
        return [
            'payload.titre' => ['nullable', 'string', 'max:120'],
            'payload.texte' => ['required', 'string', 'max:3000'],
            'payload.source' => ['nullable', 'string', 'max:200'],
            'payload.questions' => ['required', 'array', 'min:1', 'max:6'],
            'payload.questions.*.type' => ['required', 'in:'.implode(',', array_keys(self::SOUS_TYPES))],
            'solution.questions' => ['required', 'array'],
            'solution.questions.*' => ['required', 'array'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        if (count($solution['questions']) !== count($payload['questions'])) {
            return ['Il faut une solution pour chacune des '.count($payload['questions']).' questions.'];
        }

        $registre = app(RegistreTypes::class);
        $erreurs = [];

        foreach ($payload['questions'] as $rang => $question) {
            foreach ($registre->valider($question['type'], self::sousPayload($question), $solution['questions'][$rang]) as $erreur) {
                $erreurs[] = 'Question '.($rang + 1).' : '.$erreur;
            }
        }

        return $erreurs;
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $scores = [];
        $retours = [];

        foreach ($payload['questions'] as $rang => $question) {
            $resultat = self::sousType($question)->grade(self::sousPayload($question), $solution['questions'][$rang], (array) ($answer['questions'][$rang] ?? []));
            $scores[] = $resultat->score;

            if (! $resultat->correct) {
                $retours[] = 'Question '.($rang + 1).' : '.$resultat->feedback;
            }
        }

        $score = array_sum($scores) / count($scores);
        $justes = count(array_filter($scores, fn (float $score): bool => $score >= 1.0));

        if ($retours === []) {
            return GradeResult::juste();
        }

        return GradeResult::partiel($score, "{$justes} question(s) juste(s) sur ".count($scores).'. '.implode(' ', $retours));
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        foreach ($payload['questions'] as $rang => $question) {
            if (! self::sousType($question)->estRepondu(self::sousPayload($question), (array) ($answer['questions'][$rang] ?? []))) {
                return false;
            }
        }

        return true;
    }

    public function reglesReponse(): array
    {
        return [
            'questions' => ['nullable', 'array', 'max:6'],
            'questions.*' => ['nullable', 'array'],
            'questions.*.index' => ['nullable', 'integer'],
            'questions.*.valeur' => ['nullable'],
            'questions.*.texte' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        if (empty($answer['questions'])) {
            return '—';
        }

        return implode(' · ', array_map(
            fn (array $question, int $rang): string => ($rang + 1).'. '.self::sousType($question)->reponseLisible(self::sousPayload($question), (array) ($answer['questions'][$rang] ?? [])),
            $payload['questions'],
            array_keys($payload['questions']),
        ));
    }

    public function component(): string
    {
        return 'exercices.lecture-comprehension';
    }
}
