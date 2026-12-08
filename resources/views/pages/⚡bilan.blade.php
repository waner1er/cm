<?php

use App\Jeux\Catalogue;
use App\Jeux\Palmares;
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
     * Partie de jeu : manches réussies, record d'avant cette partie, étoiles et niveau suivant.
     *
     * @return array{justes: int, manches: int, etoiles: int, record: bool, suivantOuvert: bool}|null
     */
    #[Computed]
    public function resultatJeu(): ?array
    {
        if ($this->seance->mode !== 'jeu') {
            return null;
        }

        $justes = $this->seance->attempts->where('correct', true)->count();
        $manches = count($this->seance->exercices);
        $avant = Palmares::pour($this->seance->child, sauf: $this->seance)->meilleur($this->seance->jeu, $this->seance->niveau);
        $niveauSuivant = $this->seance->niveau + 1;

        return [
            'justes' => $justes,
            'manches' => $manches,
            'etoiles' => Palmares::etoilesPour($justes, $manches),
            'record' => $avant !== null && $justes / max(1, $manches) > $avant['justes'] / max(1, $avant['manches']),
            'suivantOuvert' => $niveauSuivant <= Catalogue::NIVEAUX && Palmares::pour($this->seance->child)->niveauOuvert($this->seance->jeu, $niveauSuivant),
        ];
    }

    /**
     * Rejoue le même jeu au niveau suivant.
     */
    public function niveauSuivant(): void
    {
        $enfant = SessionEnfant::enfant(request()) ?? abort(403);
        abort_if($this->seance->mode !== 'jeu', 404);
        $partie = PracticeSession::demarrerJeu($enfant, $this->seance->jeu, $this->seance->niveau + 1) ?? abort(404);

        $this->redirectRoute('enfant.seance', $partie, navigate: true);
    }

    /**
     * Relance une séance sur la même notion, ou une partie du même jeu au même niveau.
     */
    public function rejouer(): void
    {
        $enfant = SessionEnfant::enfant(request()) ?? abort(403);

        if ($this->seance->mode === 'jeu') {
            $partie = PracticeSession::demarrerJeu($enfant, $this->seance->jeu, $this->seance->niveau) ?? abort(404);
            $this->redirectRoute('enfant.seance', $partie, navigate: true);

            return;
        }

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
    $univers = \App\Support\Univers::courant(request());
    $tentatives = $seance->attempts->sortBy('id');
    $corrigees = $tentatives->reject(fn (Attempt $tentative): bool => $tentative->estEnAttente());
    $justes = $corrigees->where('correct', true)->count();
    $dessinsEnvoyes = $tentatives->count() - $corrigees->count();
    $humeur = $corrigees->isEmpty() ? Humeur::Succes : Humeur::pourBilan($justes, $corrigees->count());
    $jeu = $this->resultatJeu;

    if ($jeu) {
        $humeur = match (true) {
            $jeu['etoiles'] === 3 => Humeur::Celebration,
            $jeu['etoiles'] === 2 => Humeur::Succes,
            $jeu['etoiles'] === 1 => Humeur::Encouragement,
            default => Humeur::Erreur,
        };
    }

    $message = $jeu ? match (true) {
        $jeu['record'] => 'Nouveau record ! Tu bats ton meilleur score.',
        $jeu['etoiles'] === 3 => 'Sans faute ! Trois étoiles !',
        $jeu['suivantOuvert'] && $jeu['etoiles'] === 2 => 'Bravo ! Le niveau suivant est ouvert.',
        $jeu['etoiles'] >= 1 => 'Bien joué ! Rejoue pour gagner une étoile de plus.',
        default => 'Ce jeu demande de l’entraînement. On rejoue ?',
    } : match ($humeur) {
        Humeur::Celebration => 'Sans faute ! On fait la fête !',
        Humeur::Succes => 'Super séance, bravo !',
        Humeur::Encouragement => 'Pas mal du tout ! En rejouant, tu vas encore progresser.',
        default => 'C’était difficile, et c’est comme ça qu’on apprend. On réessaie tranquillement ?',
    };
@endphp

<div class="flex flex-col gap-8" @if ($seance->subject?->code()) data-matiere="{{ $seance->subject->code() }}" @endif>
    <x-enfant.entete />

    <x-hamster-bulle :humeur="$humeur" :attentif="false">{{ $message }}</x-hamster-bulle>

    <section class="cadre cadre--scotch flex flex-col gap-4 p-6 md:flex-row md:items-center md:justify-between md:p-8">
        <div class="flex flex-col gap-2">
            <p class="etiquette">{{ $seance->intitule($univers) }}</p>
            @if ($jeu)
                <h1 class="text-3xl">{{ $jeu['justes'] }} manche{{ $jeu['justes'] > 1 ? 's' : '' }} réussie{{ $jeu['justes'] > 1 ? 's' : '' }} sur {{ $jeu['manches'] }}</h1>
                <x-enfant.etoiles :nombre="$jeu['etoiles']" :grandes="true" />
                @if ($jeu['record'])
                    <p class="font-bold">Nouveau record !</p>
                @endif
            @elseif ($corrigees->isNotEmpty())
                <h1 class="text-3xl">{{ $justes }} réponse{{ $justes > 1 ? 's' : '' }} juste{{ $justes > 1 ? 's' : '' }} sur {{ $corrigees->count() }}</h1>
            @endif
            @if ($dessinsEnvoyes > 0)
                <p @class(['font-bold', 'text-2xl' => $corrigees->isEmpty()])>
                    {{ $dessinsEnvoyes }} dessin{{ $dessinsEnvoyes > 1 ? 's' : '' }} envoyé{{ $dessinsEnvoyes > 1 ? 's' : '' }} : ton parent va {{ $dessinsEnvoyes > 1 ? 'les' : 'le' }} regarder.
                </p>
            @endif
        </div>
        <p class="stat">
            <span class="stat-valeur text-encre!">+{{ $seance->points() }} points</span>
            <span class="stat-libelle text-encre-douce!">gagnés</span>
        </p>
    </section>

    @if (! empty($this->notionsTravaillees))
        <section class="flex flex-col gap-4" aria-labelledby="notions">
            <h2 id="notions" class="etiquette">{{ Str::ucfirst($univers->mot('notions')) }} travaillées</h2>
            <ul class="grid gap-4 lg:grid-cols-2" aria-label="Notions travaillées">
                @foreach ($this->notionsTravaillees as $notion)
                    <li wire:key="notion-{{ $loop->index }}" class="carte-notion">
                        <span class="avatar-matiere" aria-hidden="true">{{ $notion['progresse'] ? '↑' : '·' }}</span>
                        <span>
                            <span class="carte-notion-nom">{{ $notion['titre'] }}</span>
                            @if ($notion['progresse'])
                                <span class="carte-notion-detail">Ça progresse !</span>
                            @endif
                        </span>
                        <x-enfant.palier :palier="$notion['palier']" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="flex flex-col gap-4" aria-labelledby="reponses">
        <h2 id="reponses" class="etiquette">Tes réponses</h2>
        <ol class="flex flex-col gap-3">
            @foreach ($tentatives as $tentative)
                @php
                    $etat = match (true) {
                        $tentative->estEnAttente() => null,
                        $tentative->correct === true => 'juste',
                        $tentative->score > 0 => 'moitie',
                        default => 'pasencore',
                    };
                @endphp
                <li wire:key="tentative-{{ $tentative->id }}" class="retour" @if ($etat) data-etat="{{ $etat }}" @endif>
                    <span class="marque" aria-hidden="true"></span>
                    <div>
                        <p class="retour-texte">{{ $tentative->exercise->enonce() }}</p>
                    </div>
                    <span class="text-sm font-bold">
                        <span class="sr-only">{{ match ($etat) { 'juste' => 'Juste', 'moitie' => 'À moitié juste', 'pasencore' => 'Pas encore', default => '' } }}</span>
                        {{ $tentative->estEnAttente() ? 'à corriger' : $tentative->points().' pts' }}
                        @if ($tentative->indice_utilise)
                            · indice
                        @endif
                    </span>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="flex flex-wrap gap-4">
        @if ($jeu && $jeu['suivantOuvert'])
            <button type="button" wire:click="niveauSuivant" class="bouton bouton--principal">Niveau {{ $seance->niveau + 1 }} →</button>
        @endif
        @if ($seance->notion || $jeu)
            <button type="button" wire:click="rejouer" @class(['bouton', 'bouton--principal' => ! ($jeu['suivantOuvert'] ?? false)])>Rejouer</button>
        @endif
        @if ($jeu)
            <a href="{{ route('enfant.jeux') }}" wire:navigate class="bouton">Autres jeux</a>
        @endif
        @if ($seance->subject)
            <a href="{{ route('enfant.matiere', $seance->subject) }}" wire:navigate class="bouton">Retour à {{ $seance->subject->nom }}</a>
        @else
            <a href="{{ route('enfant.accueil') }}" wire:navigate class="bouton">Retour à l’accueil</a>
        @endif
    </div>
</div>
