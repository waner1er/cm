<?php

use App\Models\Child;
use App\Models\NotionMastery;
use App\Models\PracticeSession;
use App\Models\Subject;
use App\Progression\Palier;
use App\Progression\SuiviProgression;
use App\Support\Humeur;
use App\Support\SessionEnfant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Ma progression')] class extends Component
{
    #[Computed]
    public function enfant(): Child
    {
        return SessionEnfant::enfant(request()) ?? abort(403);
    }

    /**
     * @return Collection<int, Subject>
     */
    #[Computed]
    public function matieres(): Collection
    {
        return Subject::query()->orderBy('ordre')->with('domains.notions:id,domain_id,titre,ordre')->get();
    }

    /**
     * @return SupportCollection<int, NotionMastery>
     */
    #[Computed]
    public function maitrises(): SupportCollection
    {
        return $this->enfant->notionMasteries()->get()->keyBy('notion_id');
    }

    /**
     * @return array<int, int> pourcentage global par id de matière
     */
    #[Computed]
    public function pourcentages(): array
    {
        return app(SuiviProgression::class)->pourcentagesParMatiere($this->enfant);
    }

    public function debutDeSemaine(): CarbonImmutable
    {
        return CarbonImmutable::today()->subDays(6);
    }

    /**
     * Séances terminées ces 7 derniers jours, avec leur nombre de réponses justes.
     *
     * @return Collection<int, PracticeSession>
     */
    #[Computed]
    public function seancesDeLaSemaine(): Collection
    {
        return $this->enfant->practiceSessions()
            ->whereNotNull('fin')
            ->where('debut', '>=', $this->debutDeSemaine())
            ->with('notion:id,titre')
            ->withCount(['attempts', 'attempts as justes_count' => fn (Builder $tentatives) => $tentatives->where('correct', true)])
            ->latest('debut')
            ->get();
    }

    /**
     * Notions dont le palier a monté ces 7 derniers jours.
     *
     * @return SupportCollection<int, NotionMastery>
     */
    #[Computed]
    public function notionsQuiOntProgresse(): SupportCollection
    {
        $suivi = app(SuiviProgression::class);

        return $this->enfant->notionMasteries()
            ->where('derniere_activite', '>=', $this->debutDeSemaine())
            ->with('notion:id,titre')
            ->get()
            ->filter(fn (NotionMastery $maitrise): bool => $maitrise->palier()->rang()
                > Palier::depuisScore($suivi->scoreAvant($maitrise->child_id, $maitrise->notion_id, $this->debutDeSemaine()))->rang())
            ->values();
    }
};
?>

<div class="space-y-8">
    <a href="{{ route('enfant.accueil') }}" wire:navigate class="text-sm text-slate-600 underline">← Accueil</a>

    <h1 class="text-2xl font-bold">Ma progression</h1>

    @php
        $humeur = Humeur::pourProgression($this->seancesDeLaSemaine->count(), $this->notionsQuiOntProgresse->count());
        $message = match ($humeur) {
            Humeur::Celebration => 'Regarde tout ce qui a progressé cette semaine !',
            Humeur::Encouragement => 'Continue comme ça, les progrès arrivent !',
            default => 'Zzz… Pas encore de séance cette semaine. On s’y met ?',
        };
    @endphp

    <x-hamster-bulle :humeur="$humeur" :attentif="false">{{ $message }}</x-hamster-bulle>

    <section class="space-y-3" aria-labelledby="semaine">
        <h2 id="semaine" class="text-lg font-semibold">Cette semaine</h2>

        @if ($this->seancesDeLaSemaine->isEmpty())
            <p class="rounded-xl border border-dashed border-slate-300 bg-white p-4 text-slate-600">
                Pas encore de séance cette semaine.
            </p>
        @else
            <p class="text-slate-700">
                {{ $this->seancesDeLaSemaine->count() }} séance{{ $this->seancesDeLaSemaine->count() > 1 ? 's' : '' }} cette semaine.
            </p>

            @if ($this->notionsQuiOntProgresse->isNotEmpty())
                <div class="rounded-xl border border-green-200 bg-green-50 p-4">
                    <p class="font-semibold text-green-800">Ça progresse :</p>
                    <ul class="mt-1 space-y-1">
                        @foreach ($this->notionsQuiOntProgresse as $maitrise)
                            <li wire:key="progres-{{ $maitrise->id }}" class="flex items-center justify-between gap-3">
                                <span>{{ $maitrise->notion->titre }}</span>
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $maitrise->palier()->classeCouleur() }}">{{ $maitrise->palier()->libelle() }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <ul class="space-y-2">
                @foreach ($this->seancesDeLaSemaine as $seance)
                    <li wire:key="seance-{{ $seance->id }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3">
                        <span>
                            <span class="text-sm text-slate-500">{{ $seance->debut->translatedFormat('l j F') }}</span>
                            <span class="block font-medium">{{ $seance->mode === 'mission' ? 'Mission du jour' : $seance->notion?->titre }}</span>
                        </span>
                        <span class="shrink-0 text-sm text-slate-600">{{ $seance->justes_count }} / {{ $seance->attempts_count }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="space-y-4" aria-labelledby="matieres">
        <h2 id="matieres" class="text-lg font-semibold">Mes matières</h2>

        @foreach ($this->matieres as $matiere)
            @php($pourcentage = $this->pourcentages[$matiere->id] ?? 0)
            <details wire:key="matiere-{{ $matiere->id }}" class="rounded-xl border border-slate-200 bg-white p-4">
                <summary class="cursor-pointer list-none space-y-2">
                    <span class="flex items-center justify-between gap-3">
                        <span class="font-semibold">{{ $matiere->icone }} {{ $matiere->nom }}</span>
                        <span class="text-sm font-medium text-slate-600">{{ $pourcentage }} %</span>
                    </span>
                    <span class="block h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="{{ $matiere->nom }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pourcentage }}">
                        <span class="block h-full rounded-full {{ $matiere->classeCouleur() }}" style="width: {{ $pourcentage }}%"></span>
                    </span>
                </summary>

                <div class="mt-4 space-y-3">
                    @foreach ($matiere->domains as $domaine)
                        <div wire:key="domaine-{{ $domaine->id }}">
                            <h3 class="text-sm font-semibold text-slate-700">{{ $domaine->nom }}</h3>
                            <ul class="mt-2 flex flex-wrap gap-2">
                                @foreach ($domaine->notions as $notion)
                                    @php($palier = $this->maitrises->get($notion->id)?->palier())
                                    <li
                                        wire:key="notion-{{ $notion->id }}"
                                        @class([
                                            'rounded-full px-3 py-1 text-xs font-medium',
                                            $palier?->classeCouleur() ?? 'bg-slate-100 text-slate-500',
                                        ])
                                        title="{{ $palier?->libelle() ?? 'Pas encore travaillée' }}"
                                    >
                                        {{ $notion->titre }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </details>
        @endforeach

        <p class="flex flex-wrap gap-2 text-xs text-slate-600" aria-label="Légende">
            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-500">Pas encore travaillée</span>
            @foreach (Palier::cases() as $palier)
                <span class="rounded-full px-2 py-0.5 {{ $palier->classeCouleur() }}">{{ $palier->libelle() }}</span>
            @endforeach
        </p>
    </section>
</div>
