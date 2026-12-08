{{--
    Acteur d'une scène, en pixel art animé (fusée, voilier, oiseau, vaisseau, grenouille, ballon) : il part de `depart`
    et file vers la cible choisie (`acteur` dans Alpine), en pourcentage du plateau ; `pose` choisit sa séquence
    (vol, saut, ouverte, avale…). Décoratif : la réponse est portée par la cible.
--}}
@props(['decor', 'depart'])

@php
    [$sprite, $pose] = [
        'fusee' => ['fusee', 'vol'],
        'bateau' => ['voilier', 'vol'],
        'oiseau' => ['oiseau', 'vol'],
        'tir' => ['vaisseau', 'vol'],
        'glouton' => ['grenouille', 'repos'],
        'paniers' => ['ballon', 'repos'],
    ][$decor];
@endphp

<span
    class="scene-acteur"
    data-acteur="{{ $decor }}"
    style="--ax: {{ $depart['x'] }}%; --ay: {{ $depart['y'] }}%"
    x-bind:style="styleActeur()"
    x-bind:data-parti="acteur ? 'oui' : null"
    aria-hidden="true"
>
    <x-scenes.pixel :nom="$sprite" :image="$pose" x-bind:data-image="pose ?? '{{ $pose }}'" />
</span>
