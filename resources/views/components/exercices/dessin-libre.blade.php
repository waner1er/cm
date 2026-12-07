{{--
    Dessin libre : ardoise (composant Alpine `dessinLibre`, resources/js/dessin.js) et grille de critères
    montrée à l'enfant (« Ton dessin doit montrer »). Après l'envoi, la séance passe `reponse.dessin`
    (adresse du PNG rangé) ; l'aperçu admin montre seulement la grille. Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $type = \App\Exercises\Types\DessinLibre::class;
    $saisie = $modele !== null && $solution === null;
    $couleurs = [
        '#1f2937' => 'noir',
        '#dc2626' => 'rouge',
        '#f97316' => 'orange',
        '#facc15' => 'jaune',
        '#16a34a' => 'vert',
        '#2563eb' => 'bleu',
        '#9333ea' => 'violet',
        '#92400e' => 'marron',
    ];
    $epaisseurs = [4 => 'fin', 9 => 'moyen', 18 => 'épais'];
    $classesBouton = 'bouton min-h-11! px-3! text-base!';
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    <div class="rounded-cadre bg-surface-2 p-4">
        <p class="etiquette">{{ $modele === null ? 'Grille de critères (cochée par le parent)' : 'Ton dessin doit montrer :' }}</p>
        <ul class="mt-1 list-inside list-disc">
            @foreach ($payload['criteres'] as $critere)
                <li>{{ $critere }}</li>
            @endforeach
        </ul>
    </div>

    @if ($saisie)
        <div
            wire:ignore
            wire:key="dessin-saisie"
            x-data="dessinLibre({ modele: @js($modele), largeur: {{ $type::LARGEUR }}, hauteur: {{ $type::HAUTEUR }} })"
            class="flex flex-col gap-3"
        >
            <div class="flex flex-wrap items-center gap-2" role="toolbar" aria-label="Outils de dessin">
                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Couleurs">
                    @foreach ($couleurs as $code => $nom)
                        <button
                            type="button"
                            x-on:click="choisirCouleur('{{ $code }}')"
                            :aria-pressed="! gomme && couleur === '{{ $code }}'"
                            :class="! gomme && couleur === '{{ $code }}' ? 'outline-3 outline-offset-2 outline-encre' : ''"
                            class="size-10 rounded-full border-2 border-surface shadow-bouton"
                            style="background-color: {{ $code }}"
                            aria-label="Crayon {{ $nom }}"
                        ></button>
                    @endforeach
                </div>

                <div class="flex gap-1.5" role="group" aria-label="Épaisseur">
                    @foreach ($epaisseurs as $taille => $nom)
                        <button
                            type="button"
                            x-on:click="epaisseur = {{ $taille }}"
                            :aria-pressed="epaisseur === {{ $taille }}"
                            class="{{ $classesBouton }} size-11 p-0!"
                            aria-label="Trait {{ $nom }}"
                        >
                            <span class="rounded-full bg-current" style="width: {{ $taille / 1.5 + 2 }}px; height: {{ $taille / 1.5 + 2 }}px"></span>
                        </button>
                    @endforeach
                </div>

                <button
                    type="button"
                    x-on:click="gomme = ! gomme"
                    :aria-pressed="gomme"
                    class="{{ $classesBouton }}"
                >Gomme</button>
                <button type="button" x-on:click="annuler()" :disabled="nombreTraits === 0" class="{{ $classesBouton }} bouton--calme disabled:opacity-40">↶ Annuler</button>
                <button type="button" x-on:click="toutEffacer()" :disabled="nombreTraits === 0" class="{{ $classesBouton }} bouton--calme disabled:opacity-40">Tout effacer</button>
            </div>

            <canvas
                x-ref="ardoise"
                width="{{ $type::LARGEUR }}"
                height="{{ $type::HAUTEUR }}"
                x-on:pointerdown.prevent="appui($event)"
                x-on:pointermove="mouvement($event)"
                x-on:pointerup="relache()"
                x-on:pointercancel="relache()"
                class="block h-auto w-full max-w-3xl cursor-crosshair touch-none rounded-cadre border-2 border-trait bg-white"
                role="img"
                aria-label="Ardoise de dessin"
            ></canvas>
        </div>
    @elseif (filled($reponse['dessin'] ?? null))
        <img src="{{ $reponse['dessin'] }}" alt="Ton dessin" class="block h-auto w-full max-w-3xl rounded-cadre border-2 border-trait bg-white">
    @endif
</div>
