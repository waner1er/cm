{{--
    Le hamster qui parle : il accompagne l'enfant sur chaque écran, avec une bulle qui dit où on en est.
    Le contenu de la bulle est le slot ; `humeur` et `attentif` sont passés à <x-hamster>.
--}}
@props(['humeur' => \App\Support\Humeur::Neutre, 'attentif' => true])

@php
    $humeur = $humeur instanceof \App\Support\Humeur ? $humeur : \App\Support\Humeur::from($humeur);
@endphp

<div {{ $attributes->class('flex items-end gap-2') }} data-hamster-bulle>
    <x-hamster :humeur="$humeur" :attentif="$attentif" class="size-28" wire:key="hamster-{{ $humeur->value }}" />

    <div class="relative mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-base font-medium text-amber-950 shadow-sm" role="status">
        <span class="absolute -left-2 bottom-3 size-4 rotate-45 border-b border-l border-amber-200 bg-amber-50" aria-hidden="true"></span>
        <span class="relative">{{ $slot }}</span>
    </div>
</div>
