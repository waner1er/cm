{{--
    Scène de QCM : chaque choix est porté par une cible en pixel art (planète, bouée, nuage) ; au clic, l'acteur
    (fusée, voilier, oiseau) y file, puis la réponse part toute seule. Au clavier : flèches puis « Valider ».
    Même réponse et mêmes états que <x-exercices.qcm> (`index`). `decor` : fusee, bateau ou oiseau.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => [], 'decor' => 'fusee'])

@php
    use App\Jeux\Scenes;

    $bonne = isset($solution['index']) ? (int) $solution['index'] : null;
    $choisie = isset($reponse['index']) ? (int) $reponse['index'] : null;
    $nom = $modele ? "{$modele}-index" : 'apercu-'.md5(json_encode($payload));
    $positions = $decor === 'bateau'
        ? array_map(fn (array $position): array => ['x' => $position['x'], 'y' => 58 + ($position['y'] - 28) / 2], Scenes::positions(count($payload['choix'])))
        : Scenes::positions(count($payload['choix']), haut: $decor === 'oiseau' ? 22 : 18);
    $saisie = $modele !== null && $solution === null;
    $depart = ['fusee' => ['x' => 8, 'y' => 78], 'bateau' => ['x' => 9, 'y' => 80], 'oiseau' => ['x' => 9, 'y' => 16]][$decor];
    $planetes = ['planete-jaune', 'planete-rose', 'planete-bleu', 'planete-vert'];
@endphp

<fieldset class="scene" data-decor="{{ $decor }}">
    <legend class="mb-5 text-xl font-bold">{{ $payload['question'] }}</legend>

    <div
        class="scene-plateau"
        x-data="scene({ decor: @js($decor), auto: {{ $saisie ? 'true' : 'false' }}, posee: {{ $choisie !== null && ! $saisie ? 'true' : 'false' }} })"
        @if ($saisie)
            x-on:pointerdown="parPointeur = true"
            x-on:keydown="parPointeur = false"
            x-on:change="choisir($event)"
        @endif
    >
        <x-scenes.fond :decor="$decor" />

        @foreach ($payload['choix'] as $index => $choix)
            @php
                $etat = match (true) {
                    $bonne === null => null,
                    $index === $bonne => $choisie === $index ? 'juste' : 'correction',
                    $index === $choisie => 'pasencore',
                    default => null,
                };
            @endphp
            <label
                wire:key="cible-{{ $index }}"
                class="scene-cible"
                style="--x: {{ $positions[$index]['x'] }}%; --y: {{ $positions[$index]['y'] }}%; --rang: {{ $index }}"
                @if ($etat) data-etat="{{ $etat }}" @endif
            >
                <input
                    type="radio"
                    value="{{ $index }}"
                    name="{{ $nom }}"
                    class="sr-only"
                    @if ($modele) wire:model="{{ $modele }}.index" @endif
                    @disabled($solution !== null)
                    @checked($choisie === $index)
                >
                <span class="scene-cible-forme" aria-hidden="true">
                    @switch($decor)
                        @case('fusee')
                            <x-scenes.pixel :nom="$planetes[$index % 4]" />
                            @break
                        @case('bateau')
                            <x-scenes.pixel nom="bouee" />
                            @break
                        @default
                            <x-scenes.pixel nom="nuage" preserveAspectRatio="none" />
                    @endswitch
                </span>
                {{ \App\Support\Imagier::svg($choix) }}
                <span class="scene-cible-texte">{{ $choix }}</span>
                <x-enfant.etat :etat="$etat" />
            </label>
        @endforeach

        <x-scenes.acteur :decor="$decor" :depart="$depart" />
    </div>

    @if ($saisie)
        <p class="mt-3 text-sm text-encre-douce">Touche la bonne réponse : {{ ['fusee' => 'la fusée y file', 'bateau' => 'le voilier y navigue', 'oiseau' => 'l’oiseau s’y pose'][$decor] }}.</p>
    @endif
</fieldset>
