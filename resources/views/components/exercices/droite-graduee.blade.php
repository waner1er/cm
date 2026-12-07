{{--
    Droite graduée en SVG. Mode « placer » : l'enfant pose un point (clic, glisser, flèches du clavier),
    aimanté à `precision`. Mode « lire » : un point est affiché, l'enfant tape son abscisse.
    Avec `periodes` (frise chronologique), des bandes nommées sont dessinées au-dessus de la droite.
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Types\DroiteGraduee;

    $min = (float) $payload['min'];
    $max = (float) $payload['max'];
    $x0 = 30;
    $x1 = 570;
    $abscisse = fn (float $valeur): float => round($x0 + ($valeur - $min) / ($max - $min) * ($x1 - $x0), 2);
    $etiquettes = array_map(floatval(...), $payload['etiquettes'] ?? [$min, $max]);
    $estEtiquetee = fn (float $valeur): bool => collect($etiquettes)->contains(fn (float $etiquette): bool => abs($etiquette - $valeur) < 1e-6);
    $lire = DroiteGraduee::modeLire($payload);
    $saisie = $modele !== null && $solution === null;
    $apercu = $modele === null && $solution !== null;
    $precision = (float) ($payload['precision'] ?? $payload['pas']);
    $periodes = $payload['periodes'] ?? [];
    $hauteur = $periodes === [] ? 90 : 126;
    $couleursPeriodes = ['fill-hg/30', 'fill-ma/30', 'fill-sc/30', 'fill-fr/30', 'fill-an/30', 'fill-emc/30'];

    $placee = is_numeric($reponse['valeur'] ?? null) ? (float) $reponse['valeur'] : null;
    $attendue = ! $lire && $solution !== null ? (float) $solution['valeur'] : null;
    $juste = $placee !== null && $attendue !== null
        ? abs($placee - $attendue) <= (float) ($solution['tolerance'] ?? 0) + DroiteGraduee::EPSILON
        : null;
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    @php
        $graduationsSvg = collect(DroiteGraduee::graduations($payload))->map(function (float $valeur) use ($abscisse, $estEtiquetee): string {
            $x = $abscisse($valeur);
            $grande = $estEtiquetee($valeur);
            $trait = '<line x1="'.$x.'" x2="'.$x.'" y1="'.($grande ? 33 : 37).'" y2="'.($grande ? 57 : 53).'" stroke="currentColor" stroke-width="'.($grande ? 2.5 : 1.5).'" />';
            $texte = $grande ? '<text x="'.$x.'" y="80" text-anchor="middle" font-size="16" fill="currentColor">'.e(DroiteGraduee::ecrire($valeur)).'</text>' : '';

            return $trait.$texte;
        })->implode('');

        $periodesSvg = collect($periodes)->values()->map(function (array $periode, int $rang) use ($abscisse, $couleursPeriodes): string {
            $debut = $abscisse((float) $periode['debut']);
            $fin = $abscisse((float) $periode['fin']);

            $nomVisible = $fin - $debut >= mb_strlen($periode['nom']) * 7.5 + 8;

            return '<rect x="'.$debut.'" y="2" width="'.($fin - $debut).'" height="26" rx="4" class="'.$couleursPeriodes[$rang % count($couleursPeriodes)].'"><title>'.e($periode['nom']).'</title></rect>'
                .'<line x1="'.$debut.'" x2="'.$debut.'" y1="2" y2="36" stroke="currentColor" stroke-width="1" stroke-dasharray="3 3" />'
                .'<line x1="'.$fin.'" x2="'.$fin.'" y1="2" y2="36" stroke="currentColor" stroke-width="1" stroke-dasharray="3 3" />'
                .($nomVisible ? '<text x="'.round(($debut + $fin) / 2, 2).'" y="20" text-anchor="middle" font-size="13" font-weight="600" fill="currentColor">'.e($periode['nom']).'</text>' : '');
        })->implode('');
    @endphp

    @if ($saisie && ! $lire)
        <div
            wire:ignore
            wire:key="droite-saisie"
            x-data="droiteGraduee({ modele: @js($modele), min: {{ $min }}, max: {{ $max }}, precision: {{ $precision }}, x0: {{ $x0 }}, x1: {{ $x1 }} })"
            class="flex flex-col gap-2"
        >
            <svg
                x-ref="svg"
                viewBox="0 0 600 {{ $hauteur }}"
                class="w-full cursor-pointer touch-none select-none rounded-cadre bg-surface text-encre focus-visible:outline-3 focus-visible:outline-accent"
                tabindex="0"
                role="slider"
                aria-label="Position du point sur la droite"
                aria-valuemin="{{ $min }}"
                aria-valuemax="{{ $max }}"
                :aria-valuenow="valeur"
                x-on:pointerdown="glisse = true; placer($event)"
                x-on:pointermove="glisse && placer($event)"
                x-on:pointerup.window="glisse = false"
                x-on:keydown.right.prevent="deplacer(1)"
                x-on:keydown.up.prevent="deplacer(1)"
                x-on:keydown.left.prevent="deplacer(-1)"
                x-on:keydown.down.prevent="deplacer(-1)"
            >
                {!! $periodesSvg !!}
                <g @if ($periodes !== []) transform="translate(0 36)" @endif>
                    <line x1="{{ $x0 - 15 }}" x2="{{ $x1 + 15 }}" y1="45" y2="45" stroke="currentColor" stroke-width="2.5" />
                    {!! $graduationsSvg !!}
                    <circle x-show="valeur !== null" :cx="x" cy="45" r="10" class="fill-accent stroke-surface" stroke-width="3" />
                </g>
            </svg>
            <p class="text-sm text-encre-douce">Clique ou appuie sur la droite pour placer le point (les flèches du clavier le déplacent).</p>
        </div>
    @else
        <svg viewBox="0 0 600 {{ $hauteur }}" class="w-full select-none rounded-cadre bg-surface text-encre" role="img" aria-label="{{ $periodes === [] ? 'Droite graduée' : 'Frise chronologique' }}">
            {!! $periodesSvg !!}
            <g @if ($periodes !== []) transform="translate(0 36)" @endif>
                <line x1="{{ $x0 - 15 }}" x2="{{ $x1 + 15 }}" y1="45" y2="45" stroke="currentColor" stroke-width="2.5" />
                {!! $graduationsSvg !!}

                @if ($lire)
                    <circle cx="{{ $abscisse((float) $payload['point']) }}" cy="45" r="10" class="fill-accent stroke-surface" stroke-width="3" />
                    <text x="{{ $abscisse((float) $payload['point']) }}" y="22" text-anchor="middle" font-size="18" font-weight="700" class="fill-accent">?</text>
                @else
                    @if ($attendue !== null && ($apercu || $juste === false))
                        <circle cx="{{ $abscisse($attendue) }}" cy="45" r="10" class="fill-juste stroke-surface" stroke-width="3"><title>Bonne place</title></circle>
                    @endif
                    @if ($placee !== null && ! $apercu)
                        <circle cx="{{ $abscisse($placee) }}" cy="45" r="10" @class(['fill-juste stroke-surface' => $juste !== false, 'fill-pasencore-fond stroke-pasencore' => $juste === false]) stroke-width="3" @if ($juste === false) stroke-dasharray="4 3" @endif><title>{{ $juste === false ? 'Ton point' : 'Ton point, à la bonne place' }}</title></circle>
                    @endif
                @endif
            </g>
        </svg>

        @if ($lire)
            <div class="flex flex-wrap items-center gap-3 text-lg">
                <label for="droite-{{ $modele ?? 'apercu' }}">Le point est à</label>
                <input
                    id="droite-{{ $modele ?? 'apercu' }}"
                    type="text"
                    inputmode="decimal"
                    autocomplete="off"
                    class="trou"
                    style="--lettres: 7"
                    @if ($modele) wire:model="{{ $modele }}.texte" @endif
                    @disabled($solution !== null)
                    @if ($apercu) value="{{ $solution['reponses'][0] }}" @endif
                >
            </div>
        @endif
    @endif
</div>
