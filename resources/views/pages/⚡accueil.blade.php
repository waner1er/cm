<?php

use App\Models\Child;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Collection;
use App\Support\SessionEnfant;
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
