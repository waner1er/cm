{{--
    Fond SVG à zones (carte_zones, schema_a_legender) : toucher une zone, ou poser des étiquettes sur les zones
    (toucher une étiquette, puis sa zone ; composant Alpine `zonesSvg`). Les étiquettes posées sont des puces HTML
    placées en % au-dessus du SVG, au point (data-x, data-y) de la zone.
    Après la correction, les étiquettes sont montrées à leur bonne place : justes si l'enfant les avait bien posées,
    surlignées (correction) sinon. Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $type = isset($payload['schema']) ? \App\Exercises\Types\SchemaALegender::class : \App\Exercises\Types\CarteZones::class;
    $fond = $type::fond($payload);
    $actives = $type::zonesActives($payload);
    $etiquettes = $payload['etiquettes'] ?? [];
    $cliquer = $payload['mode'] === 'cliquer';
    $saisie = $modele !== null && $solution === null;
    $apercu = $modele === null;
    $position = fn (string $zone): string => 'left: '.round($fond['zones'][$zone]['x'] / $fond['largeur'] * 100, 2).'%; top: '.round($fond['zones'][$zone]['y'] / $fond['hauteur'] * 100, 2).'%';

    $etats = array_fill_keys(array_diff(array_keys($fond['zones']), $actives), 'inactif');
    $corrigees = [];

    if (! $saisie && $solution !== null) {
        if ($cliquer) {
            $touchee = $apercu ? null : ($reponse['zone'] ?? null);

            if (isset($fond['zones'][$touchee])) {
                $etats[$touchee] = 'faux';
            }

            $etats[$solution['zone']] = 'juste';
        } else {
            foreach ($solution['zones'] as $rang => $zone) {
                $posee = $apercu ? $zone : ($reponse['placements'][$rang] ?? null);

                if ($posee !== $zone && isset($fond['zones'][$posee])) {
                    $etats[$posee] ??= 'faux';
                }

                $etats[$zone] = $posee === $zone ? 'juste' : 'manque';
                $corrigees[] = ['texte' => $etiquettes[$rang], 'zone' => $zone, 'juste' => $posee === $zone];
            }
        }
    }

    $classesEtiquette = 'etiquette-mobile min-h-9! px-2! text-sm sm:text-base';
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    @if ($saisie)
        <div
            wire:ignore
            wire:key="zones-saisie"
            x-data="zonesSvg({
                modele: @js($modele),
                mode: @js($payload['mode']),
                actives: @js($actives),
                etiquettes: @js($etiquettes),
                ordre: @js(\App\Exercises\Melangeur::ordre(count($etiquettes), $payload)),
                positions: @js(array_map(fn (array $zone): array => [round($zone['x'] / $fond['largeur'] * 100, 2), round($zone['y'] / $fond['hauteur'] * 100, 2)], $fond['zones'])),
                noms: @js(array_map(fn (array $zone): string => $zone['nom'], $fond['zones'])),
            })"
            class="flex flex-col gap-3"
        >
            @unless ($cliquer)
                <div class="depot flex flex-wrap gap-2" aria-label="Étiquettes à placer">
                    <template x-for="rang in reserve" :key="rang">
                        <button
                            type="button"
                            x-on:click="choisir(rang)"
                            :aria-pressed="choisie === rang"
                            :data-etat="choisie === rang ? 'selectionne' : null"
                            class="{{ $classesEtiquette }}"
                            x-text="etiquettes[rang]"
                        ></button>
                    </template>
                    <p x-show="reserve.length === 0" class="py-1 text-sm text-encre-douce">Toutes les étiquettes sont posées. Touche une étiquette sur le dessin pour la reprendre.</p>
                </div>
            @endunless

            <p class="text-sm text-encre-douce" x-text="aide" aria-live="polite"></p>

            <div class="relative w-full max-w-3xl">
                <div
                    x-ref="fond"
                    x-on:click="toucher($event)"
                    x-on:keydown.enter.prevent="toucher($event)"
                    x-on:keydown.space.prevent="toucher($event)"
                    class="overflow-hidden rounded-cadre border-2 border-trait bg-white"
                >
                    {!! \App\Exercises\FondsSvg::rendre($type::dossier(), $payload[$type::cle()], $etats, interactif: true, classes: 'block h-auto w-full') !!}
                </div>

                @unless ($cliquer)
                    <template x-for="(zone, rang) in placements" :key="rang">
                        <button
                            type="button"
                            x-show="zone !== null"
                            x-on:click="reprendre(rang)"
                            :style="zone !== null ? `left: ${positions[zone][0]}%; top: ${positions[zone][1]}%` : ''"
                            :aria-label="`Reprendre l’étiquette ${etiquettes[rang]}`"
                            class="{{ $classesEtiquette }} absolute -translate-x-1/2 -translate-y-1/2 whitespace-nowrap"
                            x-text="etiquettes[rang]"
                        ></button>
                    </template>
                @endunless
            </div>
        </div>
    @else
        <div wire:key="zones-corrige" class="relative w-full max-w-3xl">
            <div class="overflow-hidden rounded-cadre border-2 border-trait bg-white">
                {!! \App\Exercises\FondsSvg::rendre($type::dossier(), $payload[$type::cle()], $etats, classes: 'block h-auto w-full') !!}
            </div>

            @foreach ($corrigees as $etiquette)
                @php($etat = $etiquette['juste'] && ! $apercu ? 'juste' : 'correction')
                <span
                    style="{{ $position($etiquette['zone']) }}"
                    class="{{ $classesEtiquette }} absolute -translate-x-1/2 -translate-y-1/2 cursor-default whitespace-nowrap"
                    data-etat="{{ $etat }}"
                >{{ $etiquette['texte'] }}<x-enfant.etat :etat="$etat" /></span>
            @endforeach
        </div>
    @endif
</div>
