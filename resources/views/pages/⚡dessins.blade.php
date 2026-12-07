<?php

use App\Exercises\StatutDessin;
use App\Models\Child;
use App\Models\Drawing;
use App\Support\Humeur;
use App\Support\SessionEnfant;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Mes dessins')] class extends Component
{
    #[Computed]
    public function enfant(): Child
    {
        return SessionEnfant::enfant(request()) ?? abort(403);
    }

    /**
     * @return Collection<int, Drawing>
     */
    #[Computed]
    public function dessins(): Collection
    {
        return Drawing::query()->pourEnfant($this->enfant)->with('attempt.exercise')->latest()->get();
    }
};
?>

@php
    $corriges = $this->dessins->where('statut', StatutDessin::Corrige)->count();
    $humeur = match (true) {
        $this->dessins->isEmpty() => Humeur::Neutre,
        $corriges > 0 => Humeur::Succes,
        default => Humeur::Attente,
    };
    $message = match ($humeur) {
        Humeur::Succes => 'Regarde ce que ton parent a pensé de tes dessins !',
        Humeur::Attente => 'Ton parent n’a pas encore regardé tes dessins. Patience !',
        default => 'Pas encore de dessin. Il y en a dans les séances de sciences et d’arts plastiques.',
    };
@endphp

<div class="flex flex-col gap-8">
    <x-enfant.entete actif="dessins" />

    <h1 class="text-3xl md:text-4xl">Mes dessins</h1>

    <x-hamster-bulle :humeur="$humeur" :attentif="false">{{ $message }}</x-hamster-bulle>

    <ul class="grid gap-8 lg:grid-cols-2">
        @foreach ($this->dessins as $dessin)
            @php
                $payload = $dessin->attempt->exercise->payload;
                $corrige = $dessin->statut === StatutDessin::Corrige;
            @endphp
            <li wire:key="dessin-{{ $dessin->id }}" class="cadre cadre--scotch flex flex-col gap-4 p-5 md:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <p class="text-lg font-bold">{{ $payload['consigne'] }}</p>
                    <span class="etiquette">{{ $corrige ? 'Corrigé' : 'Pas encore regardé' }}</span>
                </div>

                <img src="{{ route('dessins.image', $dessin) }}" alt="Ton dessin" loading="lazy" class="block h-auto w-full rounded-cadre border-2 border-trait bg-white">

                <p class="text-sm text-encre-douce">Envoyé le {{ $dessin->created_at->translatedFormat('j F Y') }}</p>

                @if ($corrige)
                    <div class="retour" data-etat="juste">
                        <div class="flex flex-col gap-2">
                            @if ($dessin->note_parent)
                                <p class="text-2xl tracking-widest" aria-label="{{ $dessin->note_parent }} étoile{{ $dessin->note_parent > 1 ? 's' : '' }} sur {{ Drawing::NOTE_MAX }}">
                                    {{ str_repeat('★', $dessin->note_parent) }}<span class="opacity-30">{{ str_repeat('★', Drawing::NOTE_MAX - $dessin->note_parent) }}</span>
                                </p>
                            @endif
                            <ul class="flex flex-col gap-1">
                                @foreach ($payload['criteres'] as $rang => $critere)
                                    @php($rempli = in_array($rang, $dessin->criteres ?? [], true))
                                    <li class="flex gap-2">
                                        <span class="font-bold" aria-hidden="true">{{ $rempli ? '✓' : '○' }}</span>
                                        <span @class(['opacity-60' => ! $rempli])>{{ $critere }}<span class="sr-only">{{ $rempli ? ' (réussi)' : ' (pas encore)' }}</span></span>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($dessin->commentaire_parent)
                                <p class="border-t-2 border-dashed border-current pt-2 italic">« {{ $dessin->commentaire_parent }} »</p>
                            @endif
                        </div>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</div>
