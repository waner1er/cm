{{--
    Cadran d'horloge à aiguilles (SVG). `minutes` : heure affichée (minutes depuis minuit).
    `anime` : les aiguilles suivent `angleHeures` / `angleMinutes` du composant Alpine parent.
--}}
@props(['minutes' => 0, 'anime' => false, 'libelle' => 'Horloge'])

@php
    $angleHeures = (($minutes % 720) / 720) * 360;
    $angleMinutes = (($minutes % 60) / 60) * 360;
@endphp

<svg viewBox="-100 -100 200 200" {{ $attributes->merge(['class' => 'cadran']) }} role="img" aria-label="{{ $libelle }}">
    <circle r="95" class="cadran-fond" />
    @for ($i = 0; $i < 60; $i++)
        <line x1="0" y1="{{ $i % 5 === 0 ? -80 : -86 }}" x2="0" y2="-90" transform="rotate({{ $i * 6 }})" class="{{ $i % 5 === 0 ? 'cadran-repere' : 'cadran-minute' }}" />
    @endfor
    @for ($h = 1; $h <= 12; $h++)
        <text x="{{ round(66 * sin(deg2rad($h * 30)), 2) }}" y="{{ round(-66 * cos(deg2rad($h * 30)) + 7, 2) }}" class="cadran-nombre">{{ $h }}</text>
    @endfor
    <line x1="0" y1="8" x2="0" y2="-46" class="cadran-heures" @if ($anime) x-bind:transform="`rotate(${angleHeures})`" @else transform="rotate({{ $angleHeures }})" @endif />
    <line x1="0" y1="10" x2="0" y2="-74" class="cadran-aiguille-minutes" @if ($anime) x-bind:transform="`rotate(${angleMinutes})`" @else transform="rotate({{ $angleMinutes }})" @endif />
    <circle r="5" class="cadran-centre" />
</svg>
