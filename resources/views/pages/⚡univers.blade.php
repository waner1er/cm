<?php

use App\Models\Child;
use App\Support\SessionEnfant;
use App\Support\Univers;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Mon univers')] class extends Component
{
    #[Computed]
    public function enfant(): Child
    {
        return SessionEnfant::enfant(request()) ?? abort(403);
    }

    public function choisir(string $univers): void
    {
        $choisi = Univers::tryFrom($univers) ?? abort(422);

        $this->enfant->update(['theme_slug' => $choisi->value]);

        // Rechargement complet : tout l'habillage de l'espace enfant change.
        $this->redirectRoute('enfant.accueil');
    }
};
?>

@php
    $premierChoix = $this->enfant->theme_slug === null;
    $actuel = $this->enfant->univers();
@endphp

<div class="flex flex-col gap-8">
    @unless ($premierChoix)
        <x-enfant.entete actif="univers" />
    @endunless

    <x-hamster-bulle humeur="encouragement">
        {{ $premierChoix ? 'Avant de commencer, choisis ton univers. Tu pourras en changer quand tu veux.' : 'Envie de changer d’air ? Choisis un autre univers.' }}
    </x-hamster-bulle>

    <h1 class="text-3xl md:text-4xl">Choisis ton univers</h1>

    <div class="grid gap-6 md:grid-cols-2">
        @foreach (Univers::cases() as $univers)
            @php($couleurs = $univers->apercu())
            <article wire:key="univers-{{ $univers->value }}" class="cadre flex flex-col gap-4 p-5 md:p-6">
                <div
                    class="flex h-24 items-end gap-3 rounded-[inherit] p-4"
                    style="background: {{ $couleurs['fond'] }}; color: {{ $couleurs['encre'] }}"
                    aria-hidden="true"
                >
                    <span class="h-10 w-16" style="background: {{ $couleurs['accent'] }}"></span>
                    <span class="etiquette" style="color: inherit">{{ $univers->mot('esthetique') }}</span>
                </div>

                <h2 class="text-2xl">{{ $univers->nom() }}</h2>
                <p>{{ $univers->mot('accroche') }}</p>
                <p class="text-encre-douce">Ici, une séance s’appelle « {{ $univers->mot('seance') }} » et une notion « {{ $univers->mot('notion') }} ».</p>

                <button
                    type="button"
                    wire:click="choisir('{{ $univers->value }}')"
                    @class(['bouton self-start', 'bouton--principal' => $univers !== $actuel || $premierChoix])
                    @if (! $premierChoix && $univers === $actuel) aria-pressed="true" @endif
                >
                    {{ ! $premierChoix && $univers === $actuel ? 'Mon univers actuel' : 'Choisir '.$univers->nom() }}
                </button>
            </article>
        @endforeach
    </div>
</div>
