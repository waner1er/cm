{{--
    Géométrie guidée : quadrillage SVG, outils de tracé (composant Alpine `geometrie`, resources/js/geometrie.js).
    Pendant la saisie, le dessin de l'enfant vit dans le navigateur (zone wire:ignore) ; après la correction,
    il est redessiné ici avec les lettres A, B, C… du polygone retenu (les retours en parlent).
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $type = \App\Exercises\Types\GeometrieGuidee::class;
    $taille = $type::TAILLE;
    $marge = $type::MARGE;
    $largeur = (int) $payload['grille']['largeur'];
    $hauteur = (int) $payload['grille']['hauteur'];
    $pointe = ($payload['fond'] ?? 'quadrillage') === 'pointe';
    $figure = $payload['figure'] ?? [];
    $outils = $type::outils($payload);
    $saisie = $modele !== null && $solution === null;
    $apercu = $modele === null;
    $objets = $apercu ? ($solution['exemple'] ?? []) : ($reponse['objets'] ?? []);
    $polygone = $solution !== null && ! $saisie ? $type::polygoneRetenu($solution, ['objets' => $objets]) : null;
    $px = fn (float $valeur): float => $marge + $valeur * $taille;
    $nomsOutils = [
        'point' => ['•', 'Point'],
        'segment' => ['⟋', 'Segment'],
        'droite' => ['⟷', 'Droite'],
        'cercle' => ['◯', 'Compas'],
        'regle' => ['📏', 'Règle'],
        'equerre' => ['📐', 'Équerre'],
    ];
    $classesBouton = 'flex items-center gap-1 rounded-lg border px-3 py-2 text-sm font-medium';
@endphp

<div class="space-y-4">
    <p class="text-xl font-semibold">{{ $payload['consigne'] }}</p>

    <div
        wire:key="geometrie-{{ $saisie ? 'saisie' : 'trace' }}"
        @if ($saisie)
            wire:ignore
            x-data="geometrie({ modele: @js($modele), largeur: {{ $largeur }}, hauteur: {{ $hauteur }}, objets: @js($type::objetsValides($objets)), figure: @js($type::objetsValides($figure)), outils: @js($outils) })"
        @endif
        class="space-y-3"
    >
        @if ($saisie)
            <div class="flex flex-wrap gap-2" role="toolbar" aria-label="Outils de géométrie">
                @foreach ([...$outils, 'gomme'] as $outil)
                    <button
                        type="button"
                        x-on:click="choisir('{{ $outil }}')"
                        :class="outil === '{{ $outil }}' ? 'border-sky-600 bg-sky-50 text-sky-800' : 'border-slate-300 bg-white text-slate-700'"
                        :aria-pressed="outil === '{{ $outil }}'"
                        class="{{ $classesBouton }}"
                    >
                        <span aria-hidden="true">{{ $outil === 'gomme' ? '🧽' : $nomsOutils[$outil][0] }}</span>
                        {{ $outil === 'gomme' ? 'Gomme' : $nomsOutils[$outil][1] }}
                    </button>
                @endforeach
                <button type="button" x-on:click="annuler()" class="{{ $classesBouton }} border-slate-300 bg-white text-slate-700">↶ Annuler</button>
                <button type="button" x-on:click="toutEffacer()" class="{{ $classesBouton }} border-slate-300 bg-white text-slate-500">Tout effacer</button>
            </div>

            <p class="text-sm text-slate-600" x-text="aide" aria-live="polite"></p>
        @endif

        <svg
            viewBox="0 0 {{ $largeur * $taille + 2 * $marge }} {{ $hauteur * $taille + 2 * $marge }}"
            class="w-full max-w-2xl rounded-xl border border-slate-200 bg-white {{ $saisie ? 'cursor-crosshair touch-none select-none' : '' }}"
            role="img"
            aria-label="Quadrillage de {{ $largeur }} carreaux sur {{ $hauteur }}"
            @if ($saisie)
                x-ref="svg"
                x-on:pointerdown="appui($event)"
                x-on:pointermove="mouvement($event)"
                x-on:pointerleave="quitter()"
            @endif
        >
            <g stroke="#cbd5e1" stroke-width="1">
                @if ($pointe)
                    @for ($x = 0; $x <= $largeur; $x++)
                        @for ($y = 0; $y <= $hauteur; $y++)
                            <circle cx="{{ $px($x) }}" cy="{{ $px($y) }}" r="2" fill="#94a3b8" stroke="none" />
                        @endfor
                    @endfor
                @else
                    @for ($x = 0; $x <= $largeur; $x++)
                        <line x1="{{ $px($x) }}" y1="{{ $marge }}" x2="{{ $px($x) }}" y2="{{ $px($hauteur) }}" />
                    @endfor
                    @for ($y = 0; $y <= $hauteur; $y++)
                        <line x1="{{ $marge }}" y1="{{ $px($y) }}" x2="{{ $px($largeur) }}" y2="{{ $px($y) }}" />
                    @endfor
                @endif
            </g>

            <x-exercices.geometrie-objets :objets="$figure" couleur="#334155" />

            @if ($saisie)
                <g x-ref="calque"></g>
            @else
                <x-exercices.geometrie-objets :objets="$objets" :couleur="$apercu ? '#15803d' : '#0369a1'" />

                @foreach ($polygone ?? [] as $rang => $sommet)
                    @php
                        $centre = [array_sum(array_column($polygone, 0)) / count($polygone), array_sum(array_column($polygone, 1)) / count($polygone)];
                        $ecart = \App\Exercises\Geometrie::distance($sommet, $centre) ?: 1.0;
                        $position = [$px($sommet[0]) + ($sommet[0] - $centre[0]) / $ecart * 18, $px($sommet[1]) + ($sommet[1] - $centre[1]) / $ecart * 18];
                    @endphp
                    <text x="{{ $position[0] }}" y="{{ $position[1] }}" text-anchor="middle" dominant-baseline="middle" font-size="18" font-weight="700" fill="#b45309">{{ \App\Exercises\Geometrie::lettre($rang) }}</text>
                @endforeach
            @endif
        </svg>
    </div>
</div>
