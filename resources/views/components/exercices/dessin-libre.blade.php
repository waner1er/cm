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
    $classesBouton = 'flex items-center gap-1 rounded-lg border px-3 py-2 text-sm font-medium';
@endphp

<div class="space-y-4">
    <p class="text-xl font-semibold">{{ $payload['consigne'] }}</p>

    <div class="rounded-xl bg-violet-50 p-4 text-violet-950">
        <p class="font-semibold">{{ $modele === null ? 'Grille de critères (cochée par le parent)' : 'Ton dessin doit montrer :' }}</p>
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
            class="space-y-3"
        >
            <div class="flex flex-wrap items-center gap-2" role="toolbar" aria-label="Outils de dessin">
                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Couleurs">
                    @foreach ($couleurs as $code => $nom)
                        <button
                            type="button"
                            x-on:click="choisirCouleur('{{ $code }}')"
                            :aria-pressed="! gomme && couleur === '{{ $code }}'"
                            :class="! gomme && couleur === '{{ $code }}' ? 'ring-2 ring-sky-600 ring-offset-2' : ''"
                            class="size-9 rounded-full border-2 border-white shadow"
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
                            :class="epaisseur === {{ $taille }} ? 'border-sky-600 bg-sky-50' : 'border-slate-300 bg-white'"
                            class="flex size-10 items-center justify-center rounded-lg border"
                            aria-label="Trait {{ $nom }}"
                        >
                            <span class="rounded-full bg-slate-800" style="width: {{ $taille / 1.5 + 2 }}px; height: {{ $taille / 1.5 + 2 }}px"></span>
                        </button>
                    @endforeach
                </div>

                <button
                    type="button"
                    x-on:click="gomme = ! gomme"
                    :aria-pressed="gomme"
                    :class="gomme ? 'border-sky-600 bg-sky-50 text-sky-800' : 'border-slate-300 bg-white text-slate-700'"
                    class="{{ $classesBouton }}"
                ><span aria-hidden="true">🧽</span> Gomme</button>
                <button type="button" x-on:click="annuler()" :disabled="nombreTraits === 0" class="{{ $classesBouton }} border-slate-300 bg-white text-slate-700 disabled:opacity-40">↶ Annuler</button>
                <button type="button" x-on:click="toutEffacer()" :disabled="nombreTraits === 0" class="{{ $classesBouton }} border-slate-300 bg-white text-slate-500 disabled:opacity-40">Tout effacer</button>
            </div>

            <canvas
                x-ref="ardoise"
                width="{{ $type::LARGEUR }}"
                height="{{ $type::HAUTEUR }}"
                x-on:pointerdown.prevent="appui($event)"
                x-on:pointermove="mouvement($event)"
                x-on:pointerup="relache()"
                x-on:pointercancel="relache()"
                class="block h-auto w-full max-w-3xl cursor-crosshair touch-none rounded-xl border-2 border-slate-300 bg-white"
                role="img"
                aria-label="Ardoise de dessin"
            ></canvas>
        </div>
    @elseif (filled($reponse['dessin'] ?? null))
        <img src="{{ $reponse['dessin'] }}" alt="Ton dessin" class="block h-auto w-full max-w-3xl rounded-xl border-2 border-slate-300 bg-white">
    @endif
</div>
