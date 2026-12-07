{{-- Avatar placeholder d'une matière : abréviation sur sa couleur (en attendant les personnages). --}}
@props(['matiere'])

<span {{ $attributes->class('avatar-matiere') }} @if ($matiere?->code()) data-matiere="{{ $matiere->code() }}" @endif aria-hidden="true">{{ $matiere?->abreviation() }}</span>
