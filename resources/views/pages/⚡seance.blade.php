<?php

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\RegistreTypes;
use App\Exercises\Types\DessinLibre;
use App\Models\Drawing;
use App\Models\Exercise;
use App\Models\PracticeSession;
use App\Support\Humeur;
use App\Support\SessionEnfant;
use Illuminate\Support\Arr;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public PracticeSession $seance;

    /** Index de l'exercice en cours dans `seance->exercices`. */
    #[Locked]
    public int $position = 0;

    /** Début de l'exercice en cours (horodatage serveur, en ms). */
    #[Locked]
    public int $debutQuestion = 0;

    #[Locked]
    public bool $indiceAffiche = false;

    /**
     * Résultat de la correction de l'exercice en cours (null tant qu'il n'est pas validé).
     *
     * @var array{correct: ?bool, score: float, feedback: ?string}|null
     */
    #[Locked]
    public ?array $correction = null;

    /**
     * Réponse de l'enfant, liée aux champs du composant d'exercice (`reponse.index`, `reponse.trous.0`…).
     *
     * @var array<string, mixed>
     */
    public array $reponse = [];

    public function mount(PracticeSession $practiceSession): void
    {
        abort_unless($practiceSession->child_id === SessionEnfant::enfant(request())?->id, 404);

        $this->seance = $practiceSession;
        $this->position = $practiceSession->attempts()->count();
        $this->debutQuestion = now()->getTimestampMs();

        if ($practiceSession->estTerminee() || $this->position >= $this->total()) {
            if (! $practiceSession->estTerminee()) {
                $practiceSession->terminer();
            }

            $this->redirectRoute('enfant.bilan', $practiceSession, navigate: true);
            $this->skipRender();
        }
    }

    public function total(): int
    {
        return count($this->seance->exercices);
    }

    #[Computed]
    public function exercice(): Exercise
    {
        return Exercise::query()->findOrFail($this->seance->exercices[$this->position]);
    }

    #[Computed]
    public function type(): ExerciseType
    {
        return app(RegistreTypes::class)->get($this->exercice->type);
    }

    /**
     * Humeur du hamster selon les réponses de la séance (voir `Humeur::pourSeance`).
     */
    public function humeur(): Humeur
    {
        if ($this->correction !== null && $this->correction['correct'] === null) {
            return Humeur::Succes;
        }

        return Humeur::pourSeance(
            $this->seance->attempts()->corrigees()->orderBy('id')->pluck('score')->map(fn (mixed $score): float => (float) $score)->all(),
            corrige: $this->correction !== null,
            indiceAffiche: $this->indiceAffiche,
            reponseManquante: $this->getErrorBag()->has('reponse'),
            dernier: $this->position + 1 >= $this->total(),
        );
    }

    public function afficherIndice(): void
    {
        if ($this->correction === null && filled($this->exercice->indice)) {
            $this->indiceAffiche = true;
        }
    }

    public function valider(): void
    {
        if ($this->correction !== null) {
            return;
        }

        $regles = $this->type->reglesReponse();
        $this->validate(Arr::mapWithKeys($regles, fn (mixed $regle, string $cle): array => ["reponse.{$cle}" => $regle]));

        $exercice = $this->exercice;
        $reponse = Arr::only($this->reponse, array_filter(array_keys($regles), fn (string $cle): bool => ! str_contains($cle, '.')));

        if (! $this->type->estRepondu($exercice->payload, $reponse)) {
            $this->addError('reponse', 'Réponds avant de valider.');

            return;
        }

        $resultat = $this->type->grade($exercice->payload, $exercice->solution, $reponse);

        $tentative = $this->seance->attempts()->firstOrCreate(['exercise_id' => $exercice->id], [
            'reponse' => $resultat->needsReview ? Arr::except($reponse, 'image') : $reponse,
            'correct' => $resultat->correct,
            'score' => $resultat->score,
            'duree_ms' => max(0, now()->getTimestampMs() - $this->debutQuestion),
            'indice_utilise' => $this->indiceAffiche,
        ]);

        if ($resultat->needsReview) {
            $dessin = $tentative->drawing ?? Drawing::enregistrer($tentative, DessinLibre::png($reponse));
            $this->reponse = ['dessin' => route('dessins.image', $dessin)];
        }

        $this->correction = [
            'correct' => $resultat->correct,
            'score' => $resultat->score,
            'feedback' => $resultat->feedback,
        ];
    }

    public function suivant(): void
    {
        if ($this->correction === null) {
            return;
        }

        if ($this->position + 1 >= $this->total()) {
            $this->seance->terminer();
            $this->redirectRoute('enfant.bilan', $this->seance, navigate: true);

            return;
        }

        $this->position++;
        $this->reponse = [];
        $this->correction = null;
        $this->indiceAffiche = false;
        $this->debutQuestion = now()->getTimestampMs();
        unset($this->exercice, $this->type);
    }

    public function render(): mixed
    {
        return $this->view()->title('Entraînement');
    }
};
?>

@php
    $avancement = $position + ($correction ? 1 : 0);
    $humeur = $this->humeur();
@endphp

<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <a href="{{ $seance->subject ? route('enfant.matiere', $seance->subject) : route('enfant.accueil') }}" wire:navigate class="text-sm text-slate-600 underline">← Arrêter</a>
        <span class="text-sm font-medium text-slate-600">Exercice {{ $position + 1 }} sur {{ $this->total() }}</span>
    </div>

    <div class="h-3 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $this->total() }}" aria-valuenow="{{ $avancement }}">
        <div class="h-full rounded-full bg-sky-600 transition-all" style="width: {{ round($avancement / $this->total() * 100) }}%"></div>
    </div>

    <form wire:submit="{{ $correction ? 'suivant' : 'valider' }}" wire:key="exercice-{{ $position }}" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6">
        <x-hamster :humeur="$humeur" :attentif="! $correction" wire:key="hamster-{{ $position }}-{{ $humeur->value }}-{{ $correction ? 'corrige' : 'question' }}" class="-mt-2" />

        <x-dynamic-component
            :component="$this->type->component()"
            :payload="$this->exercice->payload"
            modele="reponse"
            :solution="$correction ? $this->exercice->solution : null"
            :reponse="$reponse"
        />

        @error('reponse')
            <p class="text-sm font-medium text-red-600">{{ $message }}</p>
        @enderror

        @if ($indiceAffiche)
            <p class="rounded-xl bg-amber-50 p-4 text-amber-900"><span class="font-semibold">Indice :</span> {{ $this->exercice->indice }}</p>
        @endif

        @if ($correction)
            <div @class([
                'space-y-2 rounded-xl p-4',
                'bg-sky-50 text-sky-900' => $correction['correct'] === null,
                'bg-green-50 text-green-900' => $correction['correct'] === true,
                'bg-amber-50 text-amber-900' => $correction['correct'] === false && $correction['score'] > 0,
                'bg-red-50 text-red-900' => $correction['correct'] === false && $correction['score'] == 0,
            ])>
                <p class="text-lg font-semibold">
                    @if ($correction['correct'] === null)
                        Bien reçu !
                    @elseif ($correction['correct'])
                        Exact !
                    @elseif ($correction['score'] > 0)
                        Presque.
                    @else
                        Raté, mais maintenant tu sais.
                    @endif
                </p>
                @if ($correction['feedback'])
                    <p>{{ $correction['feedback'] }}</p>
                @endif
                @if (filled($this->exercice->explication))
                    <p class="text-slate-700">{{ $this->exercice->explication }}</p>
                @endif
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            @if (! $correction && ! $indiceAffiche && filled($this->exercice->indice))
                <button type="button" wire:click="afficherIndice" class="text-sm text-slate-600 underline">
                    Voir un indice (−{{ \App\Models\Attempt::COUT_INDICE }} points)
                </button>
            @else
                <span></span>
            @endif

            <button type="submit" class="rounded-xl bg-sky-600 px-6 py-3 text-lg font-semibold text-white hover:bg-sky-700">
                @if (! $correction)
                    Valider
                @elseif ($position + 1 >= $this->total())
                    Voir le bilan
                @else
                    Suivant →
                @endif
            </button>
        </div>
    </form>
</div>
