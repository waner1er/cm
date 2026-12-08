<?php

use App\Jeux\Catalogue;
use App\Jeux\Jeu;
use App\Jeux\Palmares;
use App\Models\PracticeSession;
use App\Models\Subject;
use App\Support\SessionEnfant;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /**
     * Lance une partie d'un jeu au niveau choisi (s'il est ouvert pour l'enfant).
     */
    public function jouer(string $jeu, int $niveau): void
    {
        $enfant = SessionEnfant::enfant(request()) ?? abort(403);
        $partie = PracticeSession::demarrerJeu($enfant, $jeu, $niveau) ?? abort(404);

        $this->redirectRoute('enfant.seance', $partie, navigate: true);
    }

    /**
     * Matières qui ont des jeux, dans l'ordre du programme.
     *
     * @return Collection<int, Subject>
     */
    #[Computed]
    public function matieres(): Collection
    {
        $slugs = array_unique(array_map(fn (Jeu $jeu): string => $jeu->matiere, app(Catalogue::class)->tous()));

        return Subject::query()->whereIn('slug', $slugs)->orderBy('ordre')->get();
    }

    #[Computed]
    public function palmares(): Palmares
    {
        $enfant = SessionEnfant::enfant(request());

        return $enfant ? Palmares::pour($enfant) : new Palmares;
    }

    public function render(): mixed
    {
        return $this->view()->title('Jeux');
    }
};
?>

<div class="flex flex-col gap-8">
    <x-enfant.entete actif="jeux" />

    <h1 class="text-3xl md:text-4xl">Jeux</h1>

    <x-hamster-bulle humeur="encouragement">Une partie, c'est quelques manches sur une seule chose. Réussis presque toutes les manches d'un niveau pour ouvrir le suivant !</x-hamster-bulle>

    @foreach ($this->matieres as $matiere)
        <section wire:key="matiere-{{ $matiere->id }}" class="flex flex-col gap-4" @if ($matiere->code()) data-matiere="{{ $matiere->code() }}" @endif aria-labelledby="jeux-{{ $matiere->slug }}">
            <h2 id="jeux-{{ $matiere->slug }}" class="flex items-center gap-3 text-2xl">
                <x-enfant.avatar-matiere :matiere="$matiere" />
                {{ $matiere->nom }}
            </h2>

            <ul class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach (app(\App\Jeux\Catalogue::class)->pourMatiere($matiere->slug) as $jeu)
                    <li wire:key="jeu-{{ $jeu->slug }}" class="flex">
                        <x-enfant.carte-jeu :jeu="$jeu" :palmares="$this->palmares" class="flex-1" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
