<?php

use App\Models\PracticeSession;
use App\Support\SessionEnfant;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public PracticeSession $seance;

    public function mount(PracticeSession $practiceSession): void
    {
        abort_unless($practiceSession->child_id === SessionEnfant::enfant(request())?->id, 404);

        $this->seance = $practiceSession->load(['attempts.exercise', 'notion', 'subject']);

        if (! $practiceSession->estTerminee()) {
            $this->redirectRoute('enfant.seance', $practiceSession, navigate: true);
            $this->skipRender();
        }
    }

    /**
     * Relance une séance sur la même notion.
     */
    public function rejouer(): void
    {
        $enfant = SessionEnfant::enfant(request()) ?? abort(403);
        $nouvelle = PracticeSession::demarrer($enfant, $this->seance->notion) ?? abort(404);

        $this->redirectRoute('enfant.seance', $nouvelle, navigate: true);
    }

    public function render(): mixed
    {
        return $this->view()->title('Bilan');
    }
};
?>

@php
    $tentatives = $seance->attempts->sortBy('id');
    $justes = $tentatives->where('correct', true)->count();
@endphp

<div class="space-y-6">
    <div class="space-y-2 rounded-2xl border border-slate-200 bg-white p-6 text-center">
        <p class="text-sm font-medium text-slate-600">{{ $seance->notion?->titre }}</p>
        <h1 class="text-3xl font-bold">{{ $justes }} réponse{{ $justes > 1 ? 's' : '' }} juste{{ $justes > 1 ? 's' : '' }} sur {{ $tentatives->count() }}</h1>
        <p class="text-xl font-semibold text-sky-700">+{{ $seance->points() }} points</p>
    </div>

    <ol class="space-y-2">
        @foreach ($tentatives as $tentative)
            <li wire:key="tentative-{{ $tentative->id }}" class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-4">
                <span @class([
                    'mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white',
                    'bg-green-600' => $tentative->correct,
                    'bg-amber-500' => ! $tentative->correct && $tentative->score > 0,
                    'bg-red-500' => ! $tentative->correct && $tentative->score == 0,
                ])>
                    {{ $tentative->correct ? '✓' : ($tentative->score > 0 ? '~' : '✗') }}
                </span>
                <span class="flex-1">{{ $tentative->exercise->enonce() }}</span>
                <span class="shrink-0 text-sm text-slate-600">
                    {{ $tentative->points() }} pts
                    @if ($tentative->indice_utilise)
                        · indice
                    @endif
                </span>
            </li>
        @endforeach
    </ol>

    <div class="flex flex-wrap justify-center gap-3">
        <button type="button" wire:click="rejouer" class="rounded-xl bg-sky-600 px-6 py-3 font-semibold text-white hover:bg-sky-700">
            Rejouer
        </button>
        <a href="{{ route('enfant.matiere', $seance->subject) }}" wire:navigate class="rounded-xl border border-slate-300 bg-white px-6 py-3 font-semibold text-slate-700">
            Retour à {{ $seance->subject->nom }}
        </a>
    </div>
</div>
