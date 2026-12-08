{{--
    Scène de bulles : chaque bulle devient une cible (astéroïde pour le vaisseau, mouche pour la grenouille).
    Toucher une cible la vise : le vaisseau glisse dessous et tire, l'astéroïde éclate ; la grenouille saute,
    déroule sa langue et gobe la mouche. La toucher encore la relâche. « Valider » envoie.
    Même réponse et mêmes états que <x-exercices.bulles> (`choisies`). `decor` : tir ou glouton.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => [], 'decor' => 'tir'])

@php
    use App\Exercises\Melangeur;
    use App\Exercises\Types\Bulles;
    use App\Jeux\Scenes;

    $ordre = Melangeur::ordre(count($payload['bulles']), $payload);
    $bonnes = isset($solution['bonnes']) ? array_map(intval(...), $solution['bonnes']) : null;
    $choisies = $modele === null && $solution !== null ? $bonnes : Bulles::choisies($reponse);
    $apercu = $modele === null;
    $saisie = $modele !== null && $solution === null;
    $positions = Scenes::positions(count($ordre), haut: $decor === 'glouton' ? 13 : 14, bas: $decor === 'glouton' ? 47 : 42);
    $depart = $decor === 'glouton' ? ['x' => 50, 'y' => 80] : ['x' => 50, 'y' => 84];
@endphp

<fieldset class="scene" data-decor="{{ $decor }}">
    <legend class="mb-5 text-xl font-bold">{{ $payload['consigne'] }}</legend>

    <div
        class="scene-plateau"
        wire:key="scene-{{ $saisie ? 'saisie' : 'corrige' }}"
        @if ($saisie)
            wire:ignore
            x-data="scene({ decor: @js($decor), choisies: [], depart: @js($depart) })"
            x-effect="$wire.$set(@js($modele.'.choisies'), choisies.map(Number), false)"
            x-on:change="choisir($event)"
        @else
            x-data="scene()"
        @endif
    >
        <x-scenes.fond :decor="$decor" />

        <svg class="scene-trait" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <line x-ref="trait" x1="0" y1="0" x2="0" y2="0" vector-effect="non-scaling-stroke" />
        </svg>

        @foreach ($ordre as $rang => $index)
            @php
                $choisie = in_array($index, $choisies, true);
                $etat = match (true) {
                    $bonnes === null => null,
                    in_array($index, $bonnes, true) => $choisie && ! $apercu ? 'juste' : 'correction',
                    $choisie => 'pasencore',
                    default => null,
                };
            @endphp
            <label
                @class(['scene-cible', 'gobee' => $decor === 'glouton' && $choisie && ! $saisie])
                style="--x: {{ $positions[$rang]['x'] }}%; --y: {{ $positions[$rang]['y'] }}%; --rang: {{ $rang }}"
                @if ($etat) data-etat="{{ $etat }}" @endif
            >
                <input
                    type="checkbox"
                    value="{{ $index }}"
                    class="sr-only"
                    @if ($saisie) x-model="choisies" @endif
                    @disabled(! $saisie)
                    @checked($choisie)
                >
                @if ($decor === 'glouton')
                    <span class="scene-cible-forme" aria-hidden="true"></span>
                    <x-scenes.pixel nom="mouche" image="vol" />
                @else
                    <span class="scene-cible-forme" aria-hidden="true">
                        <x-scenes.pixel nom="asteroide" :image="$choisie && ! $saisie ? 'eclat' : 'repos'" />
                    </span>
                @endif
                {{ \App\Support\Imagier::svg($payload['bulles'][$index]) }}
                <span class="scene-cible-texte">{{ $payload['bulles'][$index] }}</span>
                <x-enfant.etat :etat="$etat" />
            </label>
        @endforeach

        <x-scenes.acteur :decor="$decor" :depart="$depart" />
    </div>

    @if ($saisie)
        <p class="mt-3 text-sm text-encre-douce">
            {{ $decor === 'tir' ? 'Tire sur toutes les bonnes cibles, puis valide.' : 'Fais gober à la grenouille toutes les bonnes mouches, puis valide.' }}
            Touche une cible une deuxième fois pour la relâcher.
        </p>
    @endif
</fieldset>
