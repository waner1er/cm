<?php

use App\Models\Child;
use App\Models\Notion;
use App\Models\PracticeSession;
use App\Models\Subject;
use App\Progression\MissionDuJour;
use App\Support\SessionEnfant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Accueil')] class extends Component
{
    #[Computed]
    public function enfant(): ?Child
    {
        return SessionEnfant::enfant(request());
    }

    /**
     * @return Collection<int, Subject>
     */
    #[Computed]
    public function matieres(): Collection
    {
        return Subject::query()->orderBy('ordre')->withCount('notions')->get();
    }

    /**
     * La mission déjà lancée aujourd'hui (terminée ou non).
     */
    #[Computed]
    public function mission(): ?PracticeSession
    {
        return $this->enfant ? app(MissionDuJour::class)->duJour($this->enfant) : null;
    }

    /**
     * Ce que contiendrait la mission si elle était lancée maintenant.
     *
     * @return array{revisions: SupportCollection<int, Notion>, en_cours: ?Notion}
     */
    #[Computed]
    public function programmeMission(): array
    {
        return app(MissionDuJour::class)->composer($this->enfant);
    }

    public function lancerMission(): void
    {
        $enfant = SessionEnfant::enfant(request()) ?? abort(403);
        $mission = app(MissionDuJour::class)->demarrer($enfant) ?? abort(404);

        $this->redirectRoute($mission->estTerminee() ? 'enfant.bilan' : 'enfant.seance', $mission, navigate: true);
    }

    public function changerDeProfil(): void
    {
        SessionEnfant::deconnecter();

        $this->redirectRoute('enfant.profils');
    }
};
?>

@php
    $univers = $this->enfant?->univers() ?? \App\Support\Univers::defaut();
    $missionPossible = $this->programmeMission['revisions']->isNotEmpty() || $this->programmeMission['en_cours'];
    [$humeur, $message] = match (true) {
        (bool) $this->mission?->estTerminee() => ['celebration', 'Mission accomplie ! Tu peux encore t’entraîner si tu veux.'],
        $this->mission !== null => ['encouragement', 'On termine ta mission ensemble ?'],
        (bool) $missionPossible => ['neutre', 'Bonjour '.$this->enfant?->prenom.' ! Ta '.$univers->mot('seance').' du jour t’attend. On y va ?'],
        default => ['neutre', 'Bonjour '.$this->enfant?->prenom.' ! Choisis une matière, je te suis.'],
    };
@endphp

<div class="flex flex-col gap-8">
    <x-enfant.entete actif="accueil" />

    <h1 class="sr-only">Bonjour {{ $this->enfant?->prenom }} !</h1>

    <x-hamster-bulle :humeur="$humeur">{{ $message }}</x-hamster-bulle>

    <article class="cadre cadre--mission cadre--scotch flex flex-col gap-5 p-6 md:flex-row md:items-center md:p-8" aria-labelledby="mission">
        <div class="flex flex-1 flex-col gap-3">
            <p class="etiquette">{{ $univers->mot('seance_du_jour') }}</p>

            @if ($this->mission?->estTerminee())
                <h2 id="mission" class="text-3xl">Mission accomplie !</h2>
                <p>La prochaine t’attend demain.</p>
            @elseif ($this->mission)
                <h2 id="mission" class="text-3xl">C’est commencé</h2>
                <p>Ta {{ $univers->mot('seance') }} t’attend là où tu l’as laissée.</p>
            @elseif ($missionPossible)
                <h2 id="mission" class="text-3xl">Au programme</h2>
                <ol class="flex flex-wrap gap-x-6 gap-y-2">
                    @foreach ($this->programmeMission['revisions'] as $revision)
                        <li wire:key="revision-{{ $revision->id }}" class="flex items-center gap-2">
                            <x-enfant.avatar-matiere :matiere="$revision->domain?->subject" />
                            À réviser : {{ $revision->titre }}
                        </li>
                    @endforeach
                    @if ($enCours = $this->programmeMission['en_cours'])
                        <li class="flex items-center gap-2">
                            <x-enfant.avatar-matiere :matiere="$enCours->domain?->subject" />
                            Notion du jour : {{ $enCours->titre }}
                        </li>
                    @endif
                </ol>
            @else
                <h2 id="mission" class="text-3xl">Quartier libre</h2>
                <p>Pas de mission aujourd’hui : choisis une matière ci-dessous.</p>
            @endif
        </div>

        @if ($this->mission?->estTerminee())
            <a href="{{ route('enfant.bilan', $this->mission) }}" wire:navigate class="bouton">Revoir le bilan</a>
        @elseif ($this->mission)
            <button type="button" wire:click="lancerMission" class="bouton bouton--principal">Reprendre</button>
        @elseif ($missionPossible)
            <button type="button" wire:click="lancerMission" class="bouton bouton--principal">{{ $univers->mot('depart') }}</button>
        @endif
    </article>

    <section class="flex flex-col gap-5" aria-labelledby="matieres">
        <h2 id="matieres" class="etiquette">Entraînement libre</h2>

        @if ($this->matieres->isEmpty())
            <p class="cadre p-6">Les matières arrivent bientôt.</p>
        @else
            <nav class="matieres" aria-label="Matières">
                @foreach ($this->matieres as $matiere)
                    <a
                        href="{{ route('enfant.matiere', $matiere) }}"
                        wire:navigate
                        wire:key="matiere-{{ $matiere->id }}"
                        class="matiere"
                        @if ($matiere->code()) data-matiere="{{ $matiere->code() }}" @endif
                    >
                        <span class="matiere-etiquette">
                            <span class="avatar-matiere" aria-hidden="true">{{ $matiere->abreviation() }}</span>
                            <span class="matiere-nom" title="{{ $matiere->nom }}">{{ $matiere->nomCourt() }}</span>
                        </span>
                        <span class="matiere-avancee">{{ $matiere->notions_count }} {{ $matiere->notions_count > 1 ? $univers->mot('notions') : $univers->mot('notion') }}</span>
                    </a>
                @endforeach
            </nav>
        @endif
    </section>

    <div>
        <button type="button" wire:click="changerDeProfil" class="bouton bouton--calme">Changer de profil</button>
    </div>
</div>
