{{--
    Scène de vrai ou faux : deux paniers en pixel art, « Vrai » et « Faux » ; au clic, le ballon décrit sa courbe,
    passe dans le cercle et le filet du panier choisi, puis la réponse part toute seule. Même réponse et mêmes états que <x-exercices.vrai-faux> (`valeur`).
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => [], 'chrono' => null])

@php
    $bonne = isset($solution['valeur']) ? ((bool) $solution['valeur'] ? '1' : '0') : null;
    $choisie = isset($reponse['valeur']) ? (filter_var($reponse['valeur'], FILTER_VALIDATE_BOOLEAN) ? '1' : '0') : null;
    $nom = $modele ? "{$modele}-valeur" : 'apercu-'.md5(json_encode($payload));
    $saisie = $modele !== null && $solution === null;
    $paniers = ['1' => ['libelle' => 'Vrai', 'x' => 26, 'y' => 30], '0' => ['libelle' => 'Faux', 'x' => 74, 'y' => 30]];
@endphp

<fieldset class="scene" data-decor="paniers">
    <legend class="mb-5 text-xl font-bold">{{ $payload['affirmation'] }}</legend>

    <div
        class="scene-plateau"
        x-data="scene({ decor: 'paniers', auto: {{ $saisie ? 'true' : 'false' }}, posee: {{ $choisie !== null && ! $saisie ? 'true' : 'false' }} })"
        @if ($saisie)
            x-on:pointerdown="parPointeur = true"
            x-on:keydown="parPointeur = false"
            x-on:change="choisir($event)"
        @endif
    >
        <x-scenes.fond decor="paniers" />

        @foreach ($paniers as $valeur => $panier)
            @php
                $valeur = (string) $valeur;
                $etat = match (true) {
                    $bonne === null => null,
                    $valeur === $bonne => $choisie === $valeur ? 'juste' : 'correction',
                    $valeur === $choisie => 'pasencore',
                    default => null,
                };
            @endphp
            <label
                wire:key="panier-{{ $valeur }}"
                class="scene-cible scene-panier"
                style="--x: {{ $panier['x'] }}%; --y: {{ $panier['y'] }}%"
                @if ($etat) data-etat="{{ $etat }}" @endif
            >
                <input
                    type="radio"
                    value="{{ $valeur }}"
                    name="{{ $nom }}"
                    class="sr-only"
                    @if ($modele) wire:model="{{ $modele }}.valeur" @endif
                    @disabled($solution !== null)
                    @checked($choisie === $valeur)
                >
                <span class="scene-cible-texte">{{ $panier['libelle'] }}</span>
                <x-scenes.pixel nom="panier" />
                <x-enfant.etat :etat="$etat" />
            </label>
        @endforeach

        <x-scenes.acteur decor="paniers" :depart="['x' => 50, 'y' => 82]" />
    </div>

    @if ($saisie)
        <p class="mt-3 text-sm text-encre-douce">Vrai ou faux ? Lance le ballon dans le bon panier.</p>
    @endif
</fieldset>
