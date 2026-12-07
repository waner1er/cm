<?php

namespace App\Progression;

use App\Models\Attempt;
use App\Models\Child;
use App\Models\Notion;
use App\Models\NotionMastery;
use App\Models\PracticeSession;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Met à jour la maîtrise des notions (score, boîte Leitner) à partir des tentatives d'un enfant.
 */
class SuiviProgression
{
    public function __construct(
        private MasteryCalculator $calculateur,
        private LeitnerScheduler $leitner,
    ) {}

    /**
     * Après une séance terminée : recalcule chaque notion travaillée et planifie sa prochaine révision.
     */
    public function enregistrerSeance(PracticeSession $seance): void
    {
        $aujourdhui = CarbonImmutable::now();
        $tentativesParNotion = $seance->attempts()
            ->corrigees()
            ->with('exercise:id,notion_id')
            ->get()
            ->groupBy(fn (Attempt $tentative): int => $tentative->exercise->notion_id);

        foreach ($tentativesParNotion as $notionId => $tentatives) {
            $maitrise = NotionMastery::query()->firstOrNew([
                'child_id' => $seance->child_id,
                'notion_id' => $notionId,
            ]);

            $score = $this->calculateur->score($this->historique($seance->child_id, $notionId));
            $planning = $this->leitner->planifier(
                $maitrise->boite_leitner ?? 1,
                $maitrise->prochaine_revision,
                (float) $tentatives->avg('score'),
                Palier::depuisScore($score),
                $aujourdhui,
            );

            $maitrise->fill([
                'score' => $score,
                'boite_leitner' => $planning['boite'],
                'prochaine_revision' => $planning['prochaine_revision'],
                'derniere_activite' => $aujourdhui,
            ])->save();
        }
    }

    /**
     * Après la correction d'un dessin libre par le parent : recalcule le score de maîtrise de sa notion,
     * sans toucher au planning des révisions (il a été fait à la fin de la séance).
     */
    public function recalculerNotion(int $enfantId, int $notionId): void
    {
        $maitrise = NotionMastery::query()->firstOrNew(['child_id' => $enfantId, 'notion_id' => $notionId]);

        $maitrise->fill([
            'score' => $this->calculateur->score($this->historique($enfantId, $notionId)),
            'derniere_activite' => $maitrise->derniere_activite ?? CarbonImmutable::now(),
        ])->save();
    }

    /**
     * Score de maîtrise tel qu'il était avant une date (pour voir ce qui a progressé).
     */
    public function scoreAvant(int $enfantId, int $notionId, CarbonInterface $date): int
    {
        return $this->calculateur->score($this->historique($enfantId, $notionId, $date));
    }

    /**
     * Pourcentage global de chaque matière : moyenne des scores de toutes ses notions (zéro si jamais travaillée).
     *
     * @return array<int, int> par id de matière
     */
    public function pourcentagesParMatiere(Child $enfant): array
    {
        $scores = $enfant->notionMasteries()->pluck('score', 'notion_id');

        return Notion::query()
            ->join('domains', 'domains.id', '=', 'notions.domain_id')
            ->get(['notions.id', 'domains.subject_id'])
            ->groupBy('subject_id')
            ->map(fn ($notions): int => (int) round($notions->avg(fn (Notion $notion): int => $scores[$notion->id] ?? 0)))
            ->all();
    }

    /**
     * Dernières tentatives d'un enfant sur une notion, de la plus récente à la plus ancienne.
     *
     * @return list<array{score: float, indice: bool}>
     */
    private function historique(int $enfantId, int $notionId, ?CarbonInterface $avant = null): array
    {
        return Attempt::query()
            ->corrigees()
            ->whereRelation('practiceSession', 'child_id', $enfantId)
            ->whereRelation('exercise', 'notion_id', $notionId)
            ->when($avant, fn ($query) => $query->where('created_at', '<', $avant))
            ->latest('id')
            ->limit(MasteryCalculator::FENETRE)
            ->get(['score', 'indice_utilise'])
            ->map(fn (Attempt $tentative): array => ['score' => $tentative->score, 'indice' => $tentative->indice_utilise])
            ->all();
    }
}
