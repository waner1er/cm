{{--
    Memory (composant Alpine `memory`) : cartes face cachée, deux à la fois ; une paire trouvée reste visible.
    Quand tout est trouvé, le nombre de coups part avec « Valider ». Après correction (ou en aperçu) : la liste des paires.
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Melangeur;

    $cartes = [];

    // Un dessin sur une seule carte de chaque paire : deux dessins identiques donneraient la paire.
    foreach ($payload['paires'] as $paire => [$gauche, $droite]) {
        $image = \App\Support\Imagier::svg($gauche);
        $cartes[] = ['texte' => $gauche, 'paire' => $paire, 'image' => $image?->toHtml()];
        $cartes[] = ['texte' => $droite, 'paire' => $paire, 'image' => $image === null ? \App\Support\Imagier::svg($droite)?->toHtml() : null];
    }

    $cartes = array_map(fn (int $index): array => $cartes[$index], Melangeur::ordre(count($cartes), $payload));
    $saisie = $modele !== null && $solution === null;
    $colonnes = count($cartes) <= 8 ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-3 sm:grid-cols-4';
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    @if ($saisie)
        <div wire:ignore wire:key="paires-saisie" x-data="memory({ modele: @js($modele), cartes: @js($cartes), paires: {{ count($payload['paires']) }} })" class="flex flex-col gap-3">
            <div class="grid gap-3 {{ $colonnes }}">
                <template x-for="(carte, i) in cartes" :key="i">
                    <button
                        type="button"
                        class="carte-memory"
                        x-on:click="retourner(i)"
                        x-bind:data-visible="visible(i)"
                        x-bind:data-etat="trouvees.includes(carte.paire) ? 'juste' : null"
                        x-bind:aria-label="visible(i) ? carte.texte : 'Carte ' + (i + 1) + ', face cachée'"
                    >
                        <span class="carte-memory-dos" aria-hidden="true">?</span>
                        <span class="carte-memory-face"><template x-if="carte.image"><span class="contents" x-html="carte.image"></span></template><span x-text="carte.texte"></span></span>
                    </button>
                </template>
            </div>
            <p class="flex flex-wrap justify-between gap-2 text-sm text-encre-douce" aria-live="polite">
                <span>Retourne deux cartes qui vont ensemble.</span>
                <span><span x-text="trouvees.length"></span> paire<span x-show="trouvees.length > 1">s</span> sur {{ count($payload['paires']) }} · <span x-text="coups"></span> coup<span x-show="coups > 1">s</span></span>
            </p>
            <p class="font-bold" x-show="trouvees.length === {{ count($payload['paires']) }}">Toutes les paires sont trouvées : tu peux valider.</p>
        </div>
    @else
        <ul wire:key="paires-corrige" class="grid gap-2 sm:grid-cols-2">
            @foreach ($payload['paires'] as [$gauche, $droite])
                <li class="etiquette-mobile cursor-default" @if ($solution !== null) data-etat="{{ $modele === null ? 'correction' : 'juste' }}" @endif>
                    <span class="flex-1">{{ $gauche }} <span aria-hidden="true">↔</span><span class="sr-only">va avec</span> {{ $droite }}</span>
                    <x-enfant.etat :etat="$solution !== null && $modele !== null ? 'juste' : null" />
                </li>
            @endforeach
        </ul>
    @endif
</div>
