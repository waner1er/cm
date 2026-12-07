<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;

/**
 * Écoute : un texte lu par la synthèse vocale du navigateur (Web Speech API, rien côté serveur),
 * puis une question à choix (si `choix` est donné) ou une réponse à taper (dictée de mots, mot entendu).
 * Le texte lu n'est affiché qu'après la correction.
 *
 * payload : { consigne?, texte (lu à voix haute), langue: « fr-FR » | « en-GB » | « en-US », question?, choix?: [string, …] }
 * solution : avec choix { index } — sans choix { reponses: [string, …], ignorer_accents?: bool }
 * réponse : { index } ou { texte }
 */
class Ecoute implements ExerciseType
{
    public const LANGUES = ['fr-FR', 'en-GB', 'en-US'];

    public static function slug(): string
    {
        return 'ecoute';
    }

    public static function libelle(): string
    {
        return 'Écoute';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function avecChoix(array $payload): bool
    {
        return ! empty($payload['choix']);
    }

    /**
     * La question posée après l'écoute, sous la forme attendue par le type simple qui la corrige.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function question(array $payload): array
    {
        return self::avecChoix($payload)
            ? ['question' => $payload['question'] ?? 'Qu’as-tu entendu ?', 'choix' => $payload['choix']]
            : ['question' => $payload['question'] ?? 'Écris ce que tu as entendu.'];
    }

    private function correcteur(array $payload): Qcm|SaisieCourte
    {
        return self::avecChoix($payload) ? new Qcm : new SaisieCourte;
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['nullable', 'string', 'max:300'],
            'payload.texte' => ['required', 'string', 'max:500'],
            'payload.langue' => ['required', 'in:'.implode(',', self::LANGUES)],
            'payload.question' => ['nullable', 'string', 'max:300'],
            'payload.choix' => ['sometimes', 'array', 'min:2', 'max:6'],
            'payload.choix.*' => ['required', 'string', 'max:200', 'distinct'],
            'solution.index' => ['required_with:payload.choix', 'integer', 'min:0'],
            'solution.reponses' => ['required_without:payload.choix', 'array', 'min:1'],
            'solution.reponses.*' => ['string', 'max:200'],
            'solution.ignorer_accents' => ['sometimes', 'boolean'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        return $this->correcteur($payload)->coherence(self::question($payload), $solution);
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        return $this->correcteur($payload)->grade(self::question($payload), $solution, $answer);
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return $this->correcteur($payload)->estRepondu(self::question($payload), $answer);
    }

    public function reglesReponse(): array
    {
        return [...(new Qcm)->reglesReponse(), ...(new SaisieCourte)->reglesReponse()];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        return $this->correcteur($payload)->reponseLisible(self::question($payload), $answer);
    }

    public function component(): string
    {
        return 'exercices.ecoute';
    }
}
