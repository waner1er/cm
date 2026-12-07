<?php

namespace App\Progression;

use App\Models\Child;
use App\Models\Notion;
use App\Models\NotionMastery;
use App\Models\PracticeSession;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Mission du jour (§8.3 du plan) : les révisions arrivées à échéance, puis la notion en cours.
 *
 * Notion en cours : la dernière travaillée qui n'est pas encore acquise ; à défaut, la première notion
 * pas encore commencée de la période scolaire (ou d'une période passée), dans l'ordre du programme.
 */
class MissionDuJour
{
    public const REVISIONS_MAX = 3;

    public const EXERCICES_PAR_REVISION = 2;

    /**
     * @return array{revisions: Collection<int, Notion>, en_cours: ?Notion}
     */
    public function composer(Child $enfant, ?CarbonImmutable $aujourdhui = null): array
    {
        $aujourdhui ??= CarbonImmutable::today();

        $revisions = $enfant->notionMasteries()
            ->whereDate('prochaine_revision', '<=', $aujourdhui)
            ->whereHas('notion', fn (Builder $notions) => $notions->entrainables())
            ->with('notion.domain.subject')
            ->orderBy('prochaine_revision')
            ->limit(self::REVISIONS_MAX)
            ->get()
            ->map(fn (NotionMastery $maitrise): Notion => $maitrise->notion)
            ->values();

        return [
            'revisions' => $revisions,
            'en_cours' => $this->notionEnCours($enfant, $revisions, $aujourdhui),
        ];
    }

    /**
     * La mission déjà lancée aujourd'hui, terminée ou non.
     */
    public function duJour(Child $enfant): ?PracticeSession
    {
        return $enfant->practiceSessions()
            ->where('mode', 'mission')
            ->whereDate('debut', CarbonImmutable::today())
            ->latest('id')
            ->first();
    }

    /**
     * Reprend la mission du jour, ou la compose et l'ouvre. Null s'il n'y a rien à proposer.
     */
    public function demarrer(Child $enfant): ?PracticeSession
    {
        if ($mission = $this->duJour($enfant)) {
            return $mission;
        }

        ['revisions' => $revisions, 'en_cours' => $enCours] = $this->composer($enfant);
        $exercices = collect();

        foreach ($this->repartir($revisions, $enCours) as [$notion, $nombre]) {
            $exercices = $exercices->merge(
                PracticeSession::tirerExercices($notion, $nombre, $enfant->palier($notion)->difficulte()),
            );
        }

        if ($exercices->isEmpty()) {
            return null;
        }

        return $enfant->practiceSessions()->create([
            'mode' => 'mission',
            'exercices' => $exercices->unique()->values()->all(),
            'debut' => now(),
        ]);
    }

    /**
     * Nombre d'exercices par notion : 2 par révision, le reste pour la notion en cours.
     * Sans notion en cours, les révisions se partagent toute la séance.
     *
     * @param  Collection<int, Notion>  $revisions
     * @return list<array{0: Notion, 1: int}>
     */
    private function repartir(Collection $revisions, ?Notion $enCours): array
    {
        if ($enCours !== null) {
            return [
                ...$revisions->map(fn (Notion $notion): array => [$notion, self::EXERCICES_PAR_REVISION])->all(),
                [$enCours, PracticeSession::TAILLE - self::EXERCICES_PAR_REVISION * $revisions->count()],
            ];
        }

        if ($revisions->isEmpty()) {
            return [];
        }

        $part = intdiv(PracticeSession::TAILLE, $revisions->count());
        $reste = PracticeSession::TAILLE % $revisions->count();

        return $revisions
            ->map(fn (Notion $notion, int $rang): array => [$notion, $part + ($rang < $reste ? 1 : 0)])
            ->all();
    }

    /**
     * @param  Collection<int, Notion>  $revisions
     */
    private function notionEnCours(Child $enfant, Collection $revisions, CarbonImmutable $aujourdhui): ?Notion
    {
        $commencee = $enfant->notionMasteries()
            ->where('score', '<', Palier::SEUIL_ACQUIS)
            ->whereNotIn('notion_id', $revisions->modelKeys())
            ->whereHas('notion', fn (Builder $notions) => $notions->entrainables())
            ->with('notion.domain.subject')
            ->latest('derniere_activite')
            ->first()
            ?->notion;

        if ($commencee !== null) {
            return $commencee;
        }

        return Notion::query()
            ->entrainables()
            ->whereDoesntHave('masteries', fn (Builder $maitrises) => $maitrises->whereBelongsTo($enfant))
            ->where(fn (Builder $notions) => $notions->whereNull('periode')->orWhere('periode', '<=', Notion::periodeDe($aujourdhui)))
            ->with('domain.subject')
            ->get()
            ->sortBy([
                fn (Notion $a, Notion $b): int => strcmp((string) $a->periode, (string) $b->periode),
                fn (Notion $a, Notion $b): int => $a->domain->subject->ordre <=> $b->domain->subject->ordre,
                fn (Notion $a, Notion $b): int => $a->domain->ordre <=> $b->domain->ordre,
                fn (Notion $a, Notion $b): int => $a->ordre <=> $b->ordre,
            ])
            ->first();
    }
}
