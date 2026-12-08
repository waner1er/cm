<?php

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\RegistreTypes;
use App\Exercises\Types\DessinLibre;
use App\Jeux\Scenes;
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
     * Scène animée de l'exercice (fusée, voilier, paniers, météores…), ou null pour l'affichage ordinaire.
     */
    #[Computed]
    public function scene(): ?string
    {
        return Scenes::pour($this->exercice, $this->seance->jeuDuCatalogue(), $this->seance->id);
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
        if ($this->correction === null && $this->seance->mode !== 'jeu' && filled($this->exercice->indice)) {
            $this->indiceAffiche = true;
        }
    }

    public function valider(): void
    {
        if ($this->correction !== null) {
            return;
        }

        // Jeu à chrono : une réponse arrivée bien après la fin du temps ne compte pas (3 s de marge pour le réseau).
        $chrono = $this->seance->chrono();

        if ($chrono !== null && $this->ecoule() > ($chrono + 3) * 1000) {
            $this->tempsEcoule();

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
            'duree_ms' => $this->ecoule(),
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

    /**
     * Fin du chrono d'une manche (appelée par le navigateur) : la manche est ratée.
     */
    public function tempsEcoule(): void
    {
        $chrono = $this->seance->chrono();

        // 1 s de marge : l'horloge du navigateur peut être un peu en avance.
        if ($this->correction !== null || $chrono === null || $this->ecoule() < ($chrono - 1) * 1000) {
            return;
        }

        $this->resetErrorBag();
        $this->seance->attempts()->firstOrCreate(['exercise_id' => $this->exercice->id], [
            'reponse' => [],
            'correct' => false,
            'score' => 0,
            'duree_ms' => $this->ecoule(),
            'indice_utilise' => false,
        ]);

        $this->correction = ['correct' => false, 'score' => 0.0, 'feedback' => 'Temps écoulé ! Voici la réponse attendue.'];
    }

    private function ecoule(): int
    {
        return max(0, now()->getTimestampMs() - $this->debutQuestion);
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
        unset($this->exercice, $this->type, $this->scene);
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
    $univers = $seance->child?->univers() ?? \App\Support\Univers::defaut();
    $matiere = $seance->subject;
    $estUnJeu = $seance->mode === 'jeu';
    $chrono = $seance->chrono();
    $rang = ($estUnJeu ? 'Manche ' : 'Exercice ').($position + 1).' sur '.$this->total();
    $etatRetour = match (true) {
        $correction === null, $correction['correct'] === null => null,
        $correction['correct'] => 'juste',
        $correction['score'] > 0 => 'moitie',
        default => 'pasencore',
    };
    $peutDemanderIndice = ! $estUnJeu && ! $correction && ! $indiceAffiche && filled($this->exercice->indice);
@endphp

<div class="flex flex-col gap-6" @if ($matiere?->code()) data-matiere="{{ $matiere->code() }}" @endif>
    <header class="flex flex-wrap items-center gap-x-6 gap-y-3">
        <a href="{{ $matiere ? route('enfant.matiere', $matiere) : route('enfant.accueil') }}" wire:navigate class="bouton bouton--calme">{{ $univers->mot('quitter') }}</a>

        <div class="flex min-w-56 flex-1 flex-col gap-2">
            <p class="etiquette flex flex-wrap justify-between gap-x-4">
                <span>{{ $seance->intitule($univers) }}</span>
                <span>{{ $rang }}</span>
            </p>
            <x-enfant.progression :valeur="$avancement" :max="$this->total()" :libelle="$rang" />
        </div>
    </header>

    @if ($chrono && ! $correction)
        {{-- Chrono de la manche : à zéro, le navigateur prévient le serveur, qui vérifie le temps écoulé. --}}
        <div class="chrono" wire:key="chrono-{{ $position }}" x-data="chrono({{ $chrono }})" x-on:chrono-fini="$wire.tempsEcoule()" :data-urgent="reste <= 5">
            <span class="etiquette">Chrono</span>
            <span class="chrono-piste" aria-hidden="true"><span class="chrono-barre" :style="{ width: (part * 100) + '%' }"></span></span>
            <span class="chrono-reste" role="timer" x-text="reste + ' s'">{{ $chrono }} s</span>
        </div>
    @endif

    <form wire:submit="{{ $correction ? 'suivant' : 'valider' }}" wire:key="exercice-{{ $position }}" class="flex flex-col gap-6">
        <div class="cadre flex flex-col gap-6 p-5 md:p-8">
            @if ($this->scene)
                <x-dynamic-component
                    :component="'scenes.'.$this->scene"
                    :payload="$this->exercice->payload"
                    modele="reponse"
                    :solution="$correction ? $this->exercice->solution : null"
                    :reponse="$reponse"
                    :chrono="$chrono"
                />
            @else
                <x-dynamic-component
                    :component="$this->type->component()"
                    :payload="$this->exercice->payload"
                    modele="reponse"
                    :solution="$correction ? $this->exercice->solution : null"
                    :reponse="$reponse"
                />
            @endif

            @error('reponse')
                <p class="font-bold" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
            <x-hamster :humeur="$humeur" :attentif="! $correction" wire:key="hamster-{{ $position }}-{{ $humeur->value }}-{{ $correction ? 'corrige' : 'question' }}" />

            @if ($correction)
                <div class="retour flex-1" role="status" @if ($etatRetour) data-etat="{{ $etatRetour }}" @endif>
                    <span class="marque" aria-hidden="true"></span>
                    <div>
                        <p class="retour-titre">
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
                            <p class="retour-texte">{{ $correction['feedback'] }}</p>
                        @endif
                        @if (filled($this->exercice->explication))
                            <p class="retour-texte">{{ $this->exercice->explication }}</p>
                        @endif
                    </div>
                    <button type="submit" class="bouton bouton--principal" x-data x-init="$nextTick(() => $el.focus({ preventScroll: true }))">
                        {{ $position + 1 >= $this->total() ? ($estUnJeu ? 'Voir mon score' : 'Voir le bilan') : 'Suivant →' }}
                    </button>
                </div>
            @else
                <div class="flex flex-1 flex-wrap items-end justify-between gap-4">
                    @if ($indiceAffiche)
                        <aside class="indice" aria-label="Indice">
                            <p class="indice-titre">Indice</p>
                            <p class="m-0">{{ $this->exercice->indice }}</p>
                        </aside>
                    @elseif ($peutDemanderIndice)
                        <button type="button" wire:click="afficherIndice" class="bouton bouton--calme">
                            Voir un indice (−{{ \App\Models\Attempt::COUT_INDICE }} points)
                        </button>
                    @else
                        <span></span>
                    @endif

                    <button type="submit" class="bouton bouton--principal">Valider</button>
                </div>
            @endif
        </div>
    </form>
</div>
