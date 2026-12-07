<?php

use App\Exercises\RegistreGenerateurs;
use App\Models\Notion;
use App\Models\NotionMastery;
use App\Models\PracticeSession;
use App\Models\Subject;
use App\Support\SessionEnfant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Subject $subject;

    public function mount(Subject $subject): void
    {
        $this->subject = $subject->load([
            'domains.notions' => fn ($query) => $query->withCount(['exercises as exercices_valides_count' => fn ($exercices) => $exercices->valides()->rediges()]),
        ]);
    }

    /**
     * Lance une séance d'entraînement libre sur une notion de cette matière.
     */
    public function entrainer(int $notionId): void
    {
        $enfant = SessionEnfant::enfant(request()) ?? abort(403);
        $notion = Notion::query()
            ->whereRelation('domain', 'subject_id', $this->subject->id)
            ->findOrFail($notionId);

        $seance = PracticeSession::demarrer($enfant, $notion) ?? abort(404);

        $this->redirectRoute('enfant.seance', $seance, navigate: true);
    }

    /**
     * Maîtrise de l'enfant sur les notions déjà travaillées, par id de notion.
     *
     * @return SupportCollection<int, NotionMastery>
     */
    #[Computed]
    public function maitrises(): SupportCollection
    {
        return SessionEnfant::enfant(request())?->notionMasteries()->get()->keyBy('notion_id') ?? collect();
    }

    /**
     * Slugs des notions qui ont un générateur procédural : on peut toujours s'y entraîner.
     *
     * @return list<string>
     */
    #[Computed]
    public function notionsAVolonte(): array
    {
        return app(RegistreGenerateurs::class)->notions();
    }

    /**
     * Onglets : toutes les matières, dans l'ordre du programme.
     *
     * @return Collection<int, Subject>
     */
    #[Computed]
    public function matieres(): Collection
    {
        return Subject::query()->orderBy('ordre')->get(['id', 'slug', 'nom', 'icone', 'couleur']);
    }

    public function render(): mixed
    {
        return $this->view()->title($this->subject->nom);
    }
};
?>

<div class="space-y-6">
    <a href="{{ route('enfant.accueil') }}" wire:navigate class="text-sm text-slate-600 underline">← Accueil</a>

    <nav class="flex gap-2 overflow-x-auto pb-1" aria-label="Matières">
        @foreach ($this->matieres as $onglet)
            <a
                href="{{ route('enfant.matiere', $onglet) }}"
                wire:navigate
                wire:key="onglet-{{ $onglet->id }}"
                @class([
                    'shrink-0 rounded-full px-4 py-2 text-sm font-medium whitespace-nowrap',
                    "{$onglet->classeCouleur()} text-white" => $onglet->is($subject),
                    'border border-slate-200 bg-white text-slate-700 hover:border-slate-400' => ! $onglet->is($subject),
                ])
                @if ($onglet->is($subject)) aria-current="page" @endif
            >
                {{ $onglet->icone }} {{ $onglet->nom }}
            </a>
        @endforeach
    </nav>

    <h1 class="text-2xl font-bold">{{ $subject->icone }} {{ $subject->nom }}</h1>

    <x-hamster-bulle>Ouvre une notion, puis appuie sur « S'entraîner ».</x-hamster-bulle>

    @forelse ($subject->domains as $domaine)
        <section wire:key="domaine-{{ $domaine->id }}" class="space-y-3">
            <h2 class="text-lg font-semibold">{{ $domaine->nom }}</h2>

            <ul class="space-y-2">
                @foreach ($domaine->notions as $notion)
                    @php($entrainable = $notion->exercices_valides_count > 0 || in_array($notion->slug, $this->notionsAVolonte, true))
                    <li wire:key="notion-{{ $notion->id }}">
                        <details class="group rounded-xl border border-slate-200 bg-white p-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                                <span class="font-medium">{{ $notion->titre }}</span>
                                <span class="flex shrink-0 items-center gap-2">
                                    @if ($palier = $this->maitrises->get($notion->id)?->palier())
                                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $palier->classeCouleur() }}">{{ $palier->libelle() }}</span>
                                    @endif
                                    @if (in_array($notion->slug, $this->notionsAVolonte, true))
                                        <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">Exercices à volonté</span>
                                    @elseif ($notion->exercices_valides_count > 0)
                                        <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">{{ $notion->exercices_valides_count }} exercice{{ $notion->exercices_valides_count > 1 ? 's' : '' }}</span>
                                    @endif
                                    @if ($notion->periode)
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $notion->periode }}</span>
                                    @endif
                                </span>
                            </summary>

                            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-600">
                                @foreach ($notion->objectifs as $objectif)
                                    <li>{{ $objectif }}</li>
                                @endforeach
                            </ul>

                            @if ($entrainable)
                                <button
                                    type="button"
                                    wire:click="entrainer({{ $notion->id }})"
                                    class="mt-4 rounded-xl px-5 py-2 font-semibold text-white {{ $subject->classeCouleur() }}"
                                >
                                    S'entraîner
                                </button>
                            @endif
                        </details>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-slate-600">
            Rien ici pour l'instant.
        </p>
    @endforelse
</div>
