<?php

namespace App\Progression;

use App\Models\Attempt;
use App\Models\Child;
use App\Models\Notion;
use App\Models\Subject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Activité d'un enfant sur une période, pour l'espace parent.
 */
class Activite
{
    /**
     * Une notion est en difficulté quand l'enfant y réussit moins de 60 % sur au moins 5 réponses de la période.
     */
    public const TAUX_DIFFICULTE = 0.6;

    public const TENTATIVES_MIN = 5;

    /**
     * Temps passé à répondre, nombre de séances et matières travaillées depuis une date.
     *
     * @return array{temps_ms: int, seances: int, matieres: list<string>}
     */
    public function resume(Child $enfant, CarbonInterface $depuis): array
    {
        $seances = $enfant->practiceSessions()->where('debut', '>=', $depuis)->has('attempts')->pluck('id');

        return [
            'temps_ms' => (int) Attempt::query()->whereIn('practice_session_id', $seances)->sum('duree_ms'),
            'seances' => $seances->count(),
            'matieres' => Subject::query()
                ->whereHas('notions.exercises.attempts', fn (Builder $tentatives) => $tentatives->whereIn('practice_session_id', $seances))
                ->orderBy('ordre')
                ->pluck('nom')
                ->all(),
        ];
    }

    /**
     * Notions où l'enfant réussit mal depuis une date, de la plus difficile à la moins difficile.
     *
     * @return list<array{notion: Notion, taux: int, tentatives: int}>
     */
    public function notionsEnDifficulte(Child $enfant, CarbonInterface $depuis): array
    {
        $statistiques = Attempt::query()
            ->join('practice_sessions', 'practice_sessions.id', '=', 'attempts.practice_session_id')
            ->join('exercises', 'exercises.id', '=', 'attempts.exercise_id')
            ->where('practice_sessions.child_id', $enfant->id)
            ->where('attempts.created_at', '>=', $depuis)
            ->whereNotNull('attempts.correct')
            ->groupBy('exercises.notion_id')
            ->havingRaw('count(*) >= ?', [self::TENTATIVES_MIN])
            ->havingRaw('avg(attempts.score) < '.self::TAUX_DIFFICULTE)
            ->orderByRaw('avg(attempts.score)')
            ->selectRaw('exercises.notion_id, avg(attempts.score) as taux, count(*) as tentatives')
            ->toBase()
            ->get();

        $notions = Notion::query()->findMany($statistiques->pluck('notion_id'))->keyBy('id');

        return $statistiques
            ->map(fn (object $ligne): array => [
                'notion' => $notions[$ligne->notion_id],
                'taux' => (int) round(100 * $ligne->taux),
                'tentatives' => (int) $ligne->tentatives,
            ])
            ->all();
    }
}
