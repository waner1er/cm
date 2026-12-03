<?php

use App\Models\Subject;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Subject $subject;

    public function mount(Subject $subject): void
    {
        $this->subject = $subject->load('domains.notions');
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

    @forelse ($subject->domains as $domaine)
        <section wire:key="domaine-{{ $domaine->id }}" class="space-y-3">
            <h2 class="text-lg font-semibold">{{ $domaine->nom }}</h2>

            <ul class="space-y-2">
                @foreach ($domaine->notions as $notion)
                    <li wire:key="notion-{{ $notion->id }}">
                        <details class="group rounded-xl border border-slate-200 bg-white p-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                                <span class="font-medium">{{ $notion->titre }}</span>
                                @if ($notion->periode)
                                    <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $notion->periode }}</span>
                                @endif
                            </summary>

                            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-600">
                                @foreach ($notion->objectifs as $objectif)
                                    <li>{{ $objectif }}</li>
                                @endforeach
                            </ul>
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
