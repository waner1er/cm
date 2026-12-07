<?php

use App\Models\Attempt;
use App\Models\PracticeSession;
use App\Progression\Palier;
use App\Progression\SuiviProgression;
use App\Support\Humeur;
use App\Support\SessionEnfant;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public PracticeSession $seance;

    public function mount(PracticeSession $practiceSession): void
    {
        abort_unless($practiceSession->child_id === SessionEnfant::enfant(request())?->id, 404);

        $this->seance = $practiceSession->load(['attempts.exercise.notion', 'notion', 'subject']);

        if (! $practiceSession->estTerminee()) {
            $this->redirectRoute('enfant.seance', $practiceSession, navigate: true);
            $this->skipRender();
        }
    }

    /**
     * Notions travaillées pendant la séance : palier atteint, et s'il a monté pendant la séance.
     *
     * @return list<array{titre: string, palier: Palier, progresse: bool}>
     */
    #[Computed]
    public function notionsTravaillees(): array
    {
        $suivi = app(SuiviProgression::class);
        $maitrises = $this->seance->child->notionMasteries()->get()->keyBy('notion_id');

        return $this->seance->attempts
            ->map(fn (Attempt $tentative) => $tentative->exercise->notion)
            ->unique('id')
            ->map(function ($notion) use ($suivi, $maitrises): array {
                $palier = $maitrises->get($notion->id)?->palier() ?? Palier::Decouverte;
                $avant = Palier::depuisScore($suivi->scoreAvant($this->seance->child_id, $notion->id, $this->seance->debut));

                return ['titre' => $notion->titre, 'palier' => $palier, 'progresse' => $palier->rang() > $avant->rang()];
            })
            ->values()
            ->all();
    }

    /**
     * Relance une séance sur la même notion.
     */
    public function rejouer(): void
    {
        $enfant = SessionEnfant::enfant(request()) ?? abort(403);
        abort_if($this->seance->notion === null, 404);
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
    $corrigees = $tentatives->reject(fn (Attempt $tentative): bool => $tentative->estEnAttente());
    $justes = $corrigees->where('correct', true)->count();
    $dessinsEnvoyes = $tentatives->count() - $corrigees->count();
@endphp

<div class="space-y-6">
    @php
        $humeur = $corrigees->isEmpty() ? Humeur::Succes : Humeur::pourBilan($justes, $corrigees->count());
        $message = match ($humeur) {
            Humeur::Celebration => 'Sans faute ! On fait la fête !',
            Humeur::Succes => 'Super séance, bravo !',
            Humeur::Encouragement => 'Pas mal du tout ! En rejouant, tu vas encore progresser.',
            default => 'C’était difficile, et c’est comme ça qu’on apprend. On réessaie tranquillement ?',
        };
    @endphp

    <x-hamster-bulle :humeur="$humeur" :attentif="false" class="justify-center">{{ $message }}</x-hamster-bulle>

    <div class="space-y-2 rounded-2xl border border-slate-200 bg-white p-6 text-center">
        <p class="text-sm font-medium text-slate-600">{{ $seance->mode === 'mission' ? 'Mission du jour' : $seance->notion?->titre }}</p>
        @if ($corrigees->isNotEmpty())
            <h1 class="text-3xl font-bold">{{ $justes }} réponse{{ $justes > 1 ? 's' : '' }} juste{{ $justes > 1 ? 's' : '' }} sur {{ $corrigees->count() }}</h1>
        @endif
        @if ($dessinsEnvoyes > 0)
            <p @class(['font-semibold text-sky-800', 'text-3xl' => $corrigees->isEmpty()])>
                {{ $dessinsEnvoyes }} dessin{{ $dessinsEnvoyes > 1 ? 's' : '' }} envoyé{{ $dessinsEnvoyes > 1 ? 's' : '' }} : ton parent va {{ $dessinsEnvoyes > 1 ? 'les' : 'le' }} regarder.
            </p>
        @endif
        <p class="text-xl font-semibold text-sky-700">+{{ $seance->points() }} points</p>
    </div>

    <ul class="space-y-2" aria-label="Notions travaillées">
        @foreach ($this->notionsTravaillees as $notion)
            <li wire:key="notion-{{ $loop->index }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4">
                <span class="font-medium">{{ $notion['titre'] }}</span>
                <span class="flex shrink-0 items-center gap-2">
                    @if ($notion['progresse'])
                        <span class="text-sm font-semibold text-green-700">Ça progresse !</span>
                    @endif
                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $notion['palier']->classeCouleur() }}">{{ $notion['palier']->libelle() }}</span>
                </span>
            </li>
        @endforeach
    </ul>

    <ol class="space-y-2">
        @foreach ($tentatives as $tentative)
            <li wire:key="tentative-{{ $tentative->id }}" class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-4">
                <span @class([
                    'mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white',
                    'bg-sky-500' => $tentative->estEnAttente(),
                    'bg-green-600' => $tentative->correct === true,
                    'bg-amber-500' => $tentative->correct === false && $tentative->score > 0,
                    'bg-red-500' => $tentative->correct === false && $tentative->score == 0,
                ])>
                    {{ $tentative->estEnAttente() ? '✎' : ($tentative->correct ? '✓' : ($tentative->score > 0 ? '~' : '✗')) }}
                </span>
                <span class="flex-1">{{ $tentative->exercise->enonce() }}</span>
                <span class="shrink-0 text-sm text-slate-600">
                    {{ $tentative->estEnAttente() ? 'à corriger' : $tentative->points().' pts' }}
                    @if ($tentative->indice_utilise)
                        · indice
                    @endif
                </span>
            </li>
        @endforeach
    </ol>

    <div class="flex flex-wrap justify-center gap-3">
        @if ($seance->notion)
            <button type="button" wire:click="rejouer" class="rounded-xl bg-sky-600 px-6 py-3 font-semibold text-white hover:bg-sky-700">
                Rejouer
            </button>
        @endif
        @if ($seance->subject)
            <a href="{{ route('enfant.matiere', $seance->subject) }}" wire:navigate class="rounded-xl border border-slate-300 bg-white px-6 py-3 font-semibold text-slate-700">
                Retour à {{ $seance->subject->nom }}
            </a>
        @else
            <a href="{{ route('enfant.accueil') }}" wire:navigate class="rounded-xl border border-slate-300 bg-white px-6 py-3 font-semibold text-slate-700">
                Retour à l’accueil
            </a>
        @endif
    </div>
</div>
