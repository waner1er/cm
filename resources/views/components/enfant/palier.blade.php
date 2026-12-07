{{-- Palier de maîtrise d'une notion : jauge de 4 cases + nom. Sans palier : « Pas encore travaillée ». --}}
@props(['palier' => null])

<span {{ $attributes->class('palier') }} data-palier="{{ $palier?->rang() ?? 0 }}" title="{{ $palier?->libelle() ?? 'Pas encore travaillée' }}">
    <span class="palier-jauge" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
    <span class="palier-nom">{{ $palier?->libelle() ?? 'Pas encore travaillée' }}</span>
</span>
