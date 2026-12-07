{{-- Barre de progression du thème. `valeur` et `max` en nombres ; `libelle` pour les lecteurs d'écran. --}}
@props(['valeur', 'max', 'libelle'])

@php
    $pourcentage = $max > 0 ? round(min($valeur, $max) / $max * 100) : 0;
@endphp

<div {{ $attributes->class('progression') }} role="progressbar" aria-label="{{ $libelle }}" aria-valuemin="0" aria-valuemax="{{ $max }}" aria-valuenow="{{ $valeur }}">
    <span class="progression-remplie" style="--valeur: {{ $pourcentage }}%"></span>
</div>
