<?php

use App\Exercises\RegistreGenerateurs;
use App\Jeux\Catalogue;
use App\Jeux\Jeu;
use App\Jeux\Palmares;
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
     * Lance une partie d'un jeu de cette matière au niveau choisi (s'il est ouvert pour l'enfant).
     */
    public function jouer(string $jeu, int $niveau): void
    {
        $enfant = SessionEnfant::enfant(request()) ?? abort(403);
        abort_unless(app(Catalogue::class)->trouver($jeu)?->matiere === $this->subject->slug, 404);
        $partie = PracticeSession::demarrerJeu($enfant, $jeu, $niveau) ?? abort(404);

        $this->redirectRoute('enfant.seance', $partie, navigate: true);
    }

    /**
     * @return list<Jeu>
     */
    #[Computed]
    public function jeux(): array
    {
        return app(Catalogue::class)->pourMatiere($this->subject->slug);
    }

    #[Computed]
    public function palmares(): Palmares
    {
        $enfant = SessionEnfant::enfant(request());

        return $enfant ? Palmares::pour($enfant) : new Palmares;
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

@php
    $univers = \App\Support\Univers::courant(request());
@endphp

<div class="flex flex-col gap-8" @if ($subject->code()) data-matiere="{{ $subject->code() }}" @endif>
    <x-enfant.entete />

    <nav class="nav" aria-label="Matières">
        @foreach ($this->matieres as $onglet)
            <a
                href="{{ route('enfant.matiere', $onglet) }}"
                wire:navigate
                wire:key="onglet-{{ $onglet->id }}"
                class="nav-lien"
                @if ($onglet->code()) data-matiere="{{ $onglet->code() }}" @endif
                @if ($onglet->is($subject)) aria-current="page" @endif
            >
                <span class="avatar-matiere" aria-hidden="true">{{ $onglet->abreviation() }}</span>
                {{ $onglet->nom }}
            </a>
        @endforeach
    </nav>

    <h1 class="flex items-center gap-4 text-3xl md:text-4xl">
        <x-enfant.avatar-matiere :matiere="$subject" class="size-14! text-lg!" />
        {{ $subject->nom }}
    </h1>

    <x-hamster-bulle humeur="encouragement">Choisis un jeu, ou ouvre une {{ $univers->mot('notion') }} puis appuie sur « S'entraîner ».</x-hamster-bulle>

    @if ($this->jeux !== [])
        <section class="flex flex-col gap-4" aria-labelledby="jeux">
            <h2 id="jeux" class="etiquette">Jeux</h2>
            <ul class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($this->jeux as $jeu)
                    <li wire:key="jeu-{{ $jeu->slug }}" class="flex">
                        <x-enfant.carte-jeu :jeu="$jeu" :palmares="$this->palmares" class="flex-1" />
                    </li>
                @endforeach
            </ul>
        </section>

        <h2 class="etiquette">S'entraîner sur une {{ $univers->mot('notion') }}</h2>
    @endif

    @forelse ($subject->domains as $domaine)
        <section wire:key="domaine-{{ $domaine->id }}" class="flex flex-col gap-4">
            <h2 class="etiquette">{{ $domaine->nom }}</h2>

            <ul class="grid gap-4 lg:grid-cols-2">
                @foreach ($domaine->notions as $notion)
                    @php
                        $aVolonte = in_array($notion->slug, $this->notionsAVolonte, true);
                        $entrainable = $notion->exercices_valides_count > 0 || $aVolonte;
                        $details = array_filter([
                            $aVolonte ? 'Exercices à volonté' : ($notion->exercices_valides_count > 0 ? $notion->exercices_valides_count.' exercice'.($notion->exercices_valides_count > 1 ? 's' : '') : 'Bientôt des exercices'),
                            $notion->periode ? 'Période '.ltrim($notion->periode, 'P') : null,
                        ]);
                    @endphp
                    <li wire:key="notion-{{ $notion->id }}">
                        <details class="group">
                            <summary class="carte-notion cursor-pointer list-none">
                                <x-enfant.avatar-matiere :matiere="$subject" />
                                <span>
                                    <span class="carte-notion-nom">{{ $notion->titre }}</span>
                                    <span class="carte-notion-detail">{{ implode(' · ', $details) }}</span>
                                </span>
                                <x-enfant.palier :palier="$this->maitrises->get($notion->id)?->palier()" />
                            </summary>

                            <div class="cadre mt-3 flex flex-col gap-4 p-5">
                                <ul class="flex list-disc flex-col gap-1 pl-5">
                                    @foreach ($notion->objectifs as $objectif)
                                        <li>{{ $objectif }}</li>
                                    @endforeach
                                </ul>

                                @if ($entrainable)
                                    <button type="button" wire:click="entrainer({{ $notion->id }})" class="bouton bouton--principal self-start">
                                        S'entraîner
                                    </button>
                                @endif
                            </div>
                        </details>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="cadre p-6">Rien ici pour l'instant.</p>
    @endforelse
</div>
