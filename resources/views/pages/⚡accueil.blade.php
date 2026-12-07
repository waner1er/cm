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

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <span class="flex size-14 items-center justify-center rounded-full text-2xl font-bold text-white {{ $this->enfant?->couleurAvatar() }}">
                {{ $this->enfant?->initiale() }}
            </span>
            <h1 class="text-2xl font-bold">Bonjour {{ $this->enfant?->prenom }} !</h1>
        </div>

        <button type="button" wire:click="changerDeProfil" class="text-sm text-slate-600 underline">
            Changer de profil
        </button>
    </div>

    @php
        $missionPossible = $this->programmeMission['revisions']->isNotEmpty() || $this->programmeMission['en_cours'];
        [$humeur, $message] = match (true) {
            (bool) $this->mission?->estTerminee() => ['celebration', 'Mission accomplie ! Tu peux encore t’entraîner si tu veux.'],
            $this->mission !== null => ['encouragement', 'On termine ta mission ensemble ?'],
            (bool) $missionPossible => ['neutre', 'Ta mission du jour t’attend. On y va ?'],
            default => ['neutre', 'Choisis une matière, je te suis !'],
        };
    @endphp

    <x-hamster-bulle :humeur="$humeur">{{ $message }}</x-hamster-bulle>

    <section class="space-y-3 rounded-2xl border border-sky-200 bg-sky-50 p-6" aria-labelledby="mission">
        <h2 id="mission" class="text-xl font-bold">Mission du jour</h2>

        @if ($this->mission?->estTerminee())
            <p class="text-slate-700">Mission accomplie ! La prochaine t’attend demain.</p>
            <a href="{{ route('enfant.bilan', $this->mission) }}" wire:navigate class="inline-block text-sm text-sky-800 underline">Revoir le bilan</a>
        @elseif ($this->mission)
            <p class="text-slate-700">Ta mission est commencée.</p>
            <button type="button" wire:click="lancerMission" class="rounded-xl bg-sky-600 px-5 py-2 font-semibold text-white hover:bg-sky-700">
                Reprendre la mission
            </button>
        @elseif ($missionPossible)
            <ul class="space-y-1 text-slate-700">
                @foreach ($this->programmeMission['revisions'] as $revision)
                    <li wire:key="revision-{{ $revision->id }}">🔁 À réviser : {{ $revision->titre }}</li>
                @endforeach
                @if ($this->programmeMission['en_cours'])
                    <li>🎯 Notion du jour : {{ $this->programmeMission['en_cours']->titre }}</li>
                @endif
            </ul>
            <button type="button" wire:click="lancerMission" class="rounded-xl bg-sky-600 px-5 py-2 font-semibold text-white hover:bg-sky-700">
                Commencer la mission
            </button>
        @else
            <p class="text-slate-700">Pas de mission aujourd’hui : choisis une matière ci-dessous.</p>
        @endif
    </section>

    <div class="flex items-center justify-between gap-4">
        <h2 class="text-xl font-bold">Entraînement libre</h2>
        <span class="flex gap-4">
            <a href="{{ route('enfant.dessins') }}" wire:navigate class="text-sm font-medium text-sky-800 underline">Mes dessins</a>
            <a href="{{ route('enfant.progression') }}" wire:navigate class="text-sm font-medium text-sky-800 underline">Ma progression</a>
        </span>
    </div>

    @if ($this->matieres->isEmpty())
        <p class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-slate-600">
            Les matières arrivent bientôt.
        </p>
    @else
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
            @foreach ($this->matieres as $matiere)
                <a
                    href="{{ route('enfant.matiere', $matiere) }}"
                    wire:navigate
                    wire:key="matiere-{{ $matiere->id }}"
                    class="flex flex-col items-center gap-2 rounded-xl border border-slate-200 bg-white p-5 text-center hover:border-slate-400"
                >
                    <span class="flex size-14 items-center justify-center rounded-full text-3xl {{ $matiere->classeCouleur() }}">{{ $matiere->icone }}</span>
                    <span class="font-semibold">{{ $matiere->nom }}</span>
                    <span class="text-sm text-slate-500">{{ $matiere->notions_count }} notions</span>
                </a>
            @endforeach
        </div>
    @endif
</div>
