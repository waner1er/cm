{{--
    Décor illustré de l'univers : scènes dans les marges sur grand écran, bande au pied de la page ailleurs,
    jamais derrière un exercice. Purement décoratif (aria-hidden), animations coupées si l'enfant réduit les animations.
    Sans `univers`, les quatre décors sont rendus et le CSS montre celui de `data-univers` (démo visiteur).
    Les dessins sont dans components/enfant/decors/{univers}.blade.php.
--}}
@props(['univers' => null])

@php
    $liste = $univers === null
        ? \App\Support\Univers::cases()
        : [$univers instanceof \App\Support\Univers ? $univers : \App\Support\Univers::from($univers)];
@endphp

@foreach ($liste as $decor)
    <div class="decor" data-decor="{{ $decor->value }}" aria-hidden="true">
        @include('components.enfant.decors.'.$decor->value)
    </div>
@endforeach
