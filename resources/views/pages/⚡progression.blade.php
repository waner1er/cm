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

@php
    $univers = \App\Support\Univers::courant(request());
    $humeur = Humeur::pourProgression($this->seancesDeLaSemaine->count(), $this->notionsQuiOntProgresse->count());
    $message = match ($humeur) {
        Humeur::Celebration => 'Regarde tout ce qui a progressé cette semaine !',
        Humeur::Encouragement => 'Continue comme ça, les progrès arrivent !',
        default => 'Zzz… Pas encore de séance cette semaine. On s’y met ?',
    };
    $nombre = $this->seancesDeLaSemaine->count();
@endphp

<div class="flex flex-col gap-8">
    <x-enfant.entete actif="progression" />

    <h1 class="text-3xl md:text-4xl">Ma progression</h1>

    <x-hamster-bulle :humeur="$humeur" :attentif="false">{{ $message }}</x-hamster-bulle>

    <section class="flex flex-col gap-4" aria-labelledby="semaine">
        <h2 id="semaine" class="etiquette">Cette semaine</h2>

        @if ($this->seancesDeLaSemaine->isEmpty())
            <p class="cadre p-5">Pas encore de séance cette semaine.</p>
        @else
            <div class="stats flex gap-6">
                <p class="stat">
                    <span class="stat-valeur">{{ $nombre }}</span>
                    <span class="stat-libelle">{{ $nombre > 1 ? $univers->mot('seances') : $univers->mot('seance') }} cette semaine</span>
                </p>
                <p class="stat">
                    <span class="stat-valeur">{{ $this->notionsQuiOntProgresse->count() }}</span>
                    <span class="stat-libelle">{{ $univers->mot('notions') }} en progrès</span>
                </p>
            </div>

            @if ($this->notionsQuiOntProgresse->isNotEmpty())
                <div class="retour" data-etat="juste">
                    <span class="marque" aria-hidden="true"></span>
                    <div>
                        <p class="retour-titre">Ça progresse</p>
                        <ul class="mt-2 flex flex-col gap-2">
                            @foreach ($this->notionsQuiOntProgresse as $maitrise)
                                <li wire:key="progres-{{ $maitrise->id }}" class="flex flex-wrap items-center justify-between gap-3">
                                    <span>{{ $maitrise->notion->titre }}</span>
                                    <x-enfant.palier :palier="$maitrise->palier()" />
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <ul class="grid gap-3 md:grid-cols-2">
                @foreach ($this->seancesDeLaSemaine as $seance)
                    <li wire:key="seance-{{ $seance->id }}" class="cadre flex items-center justify-between gap-3 p-4">
                        <span>
                            <span class="block text-sm text-encre-douce">{{ $seance->debut->translatedFormat('l j F') }}</span>
                            <span class="block font-bold">{{ $seance->mode === 'mission' ? $univers->mot('seance_du_jour') : $seance->notion?->titre }}</span>
                        </span>
                        <span class="shrink-0 font-chiffres">{{ $seance->justes_count }} / {{ $seance->attempts_count }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="matieres">
        <h2 id="matieres" class="etiquette">Mes matières</h2>

        @foreach ($this->matieres as $matiere)
            @php($pourcentage = $this->pourcentages[$matiere->id] ?? 0)
            <details wire:key="matiere-{{ $matiere->id }}" class="cadre p-5" @if ($matiere->code()) data-matiere="{{ $matiere->code() }}" @endif>
                <summary class="flex cursor-pointer list-none flex-col gap-3">
                    <span class="flex items-center justify-between gap-3">
                        <span class="flex items-center gap-3 text-lg font-bold">
                            <x-enfant.avatar-matiere :matiere="$matiere" />
                            {{ $matiere->nom }}
                        </span>
                        <span class="font-chiffres font-bold">{{ $pourcentage }} %</span>
                    </span>
                    <x-enfant.progression :valeur="$pourcentage" :max="100" :libelle="$matiere->nom" />
                </summary>

                <div class="mt-5 flex flex-col gap-5">
                    @foreach ($matiere->domains as $domaine)
                        <div wire:key="domaine-{{ $domaine->id }}" class="flex flex-col gap-2">
                            <h3 class="etiquette">{{ $domaine->nom }}</h3>
                            <ul class="grid gap-x-6 gap-y-2 md:grid-cols-2">
                                @foreach ($domaine->notions as $notion)
                                    <li wire:key="notion-{{ $notion->id }}" class="flex flex-wrap items-center justify-between gap-2 border-b border-dashed border-trait/30 pb-2">
                                        <span>{{ $notion->titre }}</span>
                                        <x-enfant.palier :palier="$this->maitrises->get($notion->id)?->palier()" />
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </details>
        @endforeach
    </section>
</div>
