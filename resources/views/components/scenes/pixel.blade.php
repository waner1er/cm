{{--
    Sprite en pixel art d'une scène (resources/pixels, écrit par outils/pixels/sprites.py), animé image par image.
    `image` : la séquence jouée (repos, vol, saut, ouverte, avale, bouge, eclat) ; voir « Sprites » dans scenes.css.
    Les autres attributs (classes, x-bind…) sont posés sur le SVG. Décoratif.
--}}
@props(['nom', 'image' => 'repos'])

{!! \Illuminate\Support\Str::replaceFirst('<svg ', '<svg '.$attributes->class(['pixel', "pixel-{$nom}"])->merge(['data-image' => $image, 'aria-hidden' => 'true', 'focusable' => 'false']).' ', \App\Jeux\Scenes::pixel($nom)) !!}
