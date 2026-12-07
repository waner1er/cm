{{--
    Le hamster qui accompagne l'exercice. `humeur` vient du serveur (réponses) ; avec `attentif`,
    le navigateur le fait réfléchir puis s'endormir quand l'enfant ne touche à rien, et le réveille en sursaut.
    Animation : bande de 12 frames 256 × 256 (public/images/hamster/{humeur}.webp), pilotée par Alpine.
    Les deux enveloppes (.hamster-cadre, .hamster-sprite) servent au thème : hublot de la Station, etc.
--}}
@props(['humeur' => \App\Support\Humeur::Neutre, 'attentif' => false])

@php
    $humeur = $humeur instanceof \App\Support\Humeur ? $humeur : \App\Support\Humeur::from($humeur);
@endphp

<div {{ $attributes->class('hamster-cadre') }}>
    <div
        class="hamster-sprite hamster-sprite--pilote"
        x-data="hamster({ humeur: @js($humeur->value), attentif: @js($attentif), dossier: @js(asset('images/hamster')) })"
        data-humeur="{{ $humeur->value }}"
        role="img"
        aria-label="{{ $humeur->description() }}"
        style="background-image: url('{{ asset('images/hamster/'.$humeur->value.'.webp') }}'); background-size: 1200% 100%; background-position: 0 0"
        x-bind:style="style"
    ></div>
</div>
