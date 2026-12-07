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

<div class="space-y-8">
    <a href="{{ route('enfant.accueil') }}" wire:navigate class="text-sm text-slate-600 underline">← Accueil</a>

    <h1 class="text-2xl font-bold">Mes dessins</h1>

    <x-hamster-bulle :humeur="$humeur" :attentif="false">{{ $message }}</x-hamster-bulle>

    <ul class="space-y-6">
        @foreach ($this->dessins as $dessin)
            @php
                $payload = $dessin->attempt->exercise->payload;
                $corrige = $dessin->statut === StatutDessin::Corrige;
            @endphp
            <li wire:key="dessin-{{ $dessin->id }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <p class="text-lg font-semibold">{{ $payload['consigne'] }}</p>
                    <span @class([
                        'shrink-0 rounded-full px-3 py-1 text-sm font-medium',
                        'bg-amber-100 text-amber-900' => ! $corrige,
                        'bg-green-100 text-green-900' => $corrige,
                    ])>{{ $corrige ? 'Corrigé' : 'Pas encore regardé' }}</span>
                </div>

                <img src="{{ route('dessins.image', $dessin) }}" alt="Ton dessin" loading="lazy" class="block h-auto w-full max-w-xl rounded-xl border-2 border-slate-200 bg-white">

                <p class="text-sm text-slate-500">Envoyé le {{ $dessin->created_at->translatedFormat('j F Y') }}</p>

                @if ($corrige)
                    <div class="space-y-2 rounded-xl bg-violet-50 p-4 text-violet-950">
                        @if ($dessin->note_parent)
                            <p class="text-2xl text-amber-500" aria-label="{{ $dessin->note_parent }} étoile{{ $dessin->note_parent > 1 ? 's' : '' }} sur {{ Drawing::NOTE_MAX }}">
                                {{ str_repeat('★', $dessin->note_parent) }}<span class="text-slate-300">{{ str_repeat('★', Drawing::NOTE_MAX - $dessin->note_parent) }}</span>
                            </p>
                        @endif
                        <ul class="space-y-1">
                            @foreach ($payload['criteres'] as $rang => $critere)
                                @php
                                    $rempli = in_array($rang, $dessin->criteres ?? [], true);
                                @endphp
                                <li class="flex gap-2">
                                    <span @class(['font-bold', 'text-green-700' => $rempli, 'text-slate-400' => ! $rempli])>{{ $rempli ? '✓' : '○' }}</span>
                                    <span @class(['text-slate-500' => ! $rempli])>{{ $critere }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if ($dessin->commentaire_parent)
                            <p class="border-t border-violet-200 pt-2 italic">« {{ $dessin->commentaire_parent }} »</p>
                        @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</div>
