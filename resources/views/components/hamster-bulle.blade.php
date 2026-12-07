{{--
    Le hamster qui parle : il accompagne l'enfant sur chaque écran, avec une bulle qui dit où on en est.
    Le contenu de la bulle est le slot ; `humeur` et `attentif` sont passés à <x-hamster>.
--}}
@props(['humeur' => \App\Support\Humeur::Neutre, 'attentif' => true])

@php
    $humeur = $humeur instanceof \App\Support\Humeur ? $humeur : \App\Support\Humeur::from($humeur);
@endphp

<div {{ $attributes->class('hamster') }} data-hamster-bulle>
    <x-hamster :humeur="$humeur" :attentif="$attentif" wire:key="hamster-{{ $humeur->value }}" />

    <div class="hamster-bulle">
        <div class="bulle" role="status"><p>{{ $slot }}</p></div>
    </div>
</div>
