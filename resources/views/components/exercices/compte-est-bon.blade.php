{{--
    Le compte est bon (composant Alpine `compteEstBon`) : toucher un nombre, une opération, puis un autre nombre.
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Types\CompteEstBon;

    $saisie = $modele !== null && $solution === null;
    $etapes = $modele === null ? ($solution['etapes'] ?? []) : array_values((array) ($reponse['etapes'] ?? []));
    $restants = CompteEstBon::rejouer(array_map(intval(...), $payload['nombres']), $etapes);
    $atteint = $restants !== null && in_array((int) $payload['cible'], $restants, true);
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    <p class="cible">Cible <strong class="font-chiffres">{{ $payload['cible'] }}</strong></p>

    @if ($saisie)
        <div wire:ignore wire:key="compte-saisie" x-data="compteEstBon({ modele: @js($modele), nombres: @js(array_map(intval(...), $payload['nombres'])), cible: {{ (int) $payload['cible'] }} })" class="flex flex-col items-center gap-4">
            <div class="flex flex-wrap justify-center gap-2" role="group" aria-label="Nombres">
                <template x-for="plaque in plaques" :key="plaque.id">
                    <button type="button" class="plaque" x-on:click="choisirPlaque(plaque.id)" x-bind:aria-pressed="premier === plaque.id" x-bind:data-cible="plaque.valeur === {{ (int) $payload['cible'] }}" x-text="plaque.valeur"></button>
                </template>
            </div>
            <div class="flex gap-2" role="group" aria-label="Opérations">
                @foreach (CompteEstBon::OPERATIONS as $operation)
                    <button type="button" class="plaque plaque--operation" x-on:click="choisirOperation(@js($operation))" x-bind:aria-pressed="operation === @js($operation)" x-bind:disabled="premier === null">{{ $operation }}</button>
                @endforeach
            </div>
            <p class="text-sm text-encre-douce" x-show="!trouve">Touche un nombre, une opération, puis un autre nombre.</p>
            <p class="min-h-6 font-bold" x-text="message" aria-live="polite"></p>
            <ol class="flex flex-col items-center gap-1 font-chiffres text-lg">
                <template x-for="(etape, i) in etapes" :key="i">
                    <li x-text="calcul(etape)"></li>
                </template>
            </ol>
            <button type="button" class="bouton bouton--calme" x-on:click="annuler()" x-show="etapes.length > 0">↶ Annuler le dernier calcul</button>
        </div>
    @else
        <div wire:key="compte-corrige" class="flex flex-col items-center gap-2" @if ($solution) data-etat="{{ $modele === null ? 'correction' : ($atteint ? 'juste' : 'pasencore') }}" @endif>
            <p class="etiquette">{{ $modele === null ? 'Une solution' : 'Tes calculs' }}</p>
            @if ($etapes === [] || $restants === null)
                <p>—</p>
            @else
                <ol class="flex flex-col items-center gap-1 font-chiffres text-lg">
                    @foreach ($etapes as $etape)
                        <li>{{ $etape[0] }} {{ $etape[1] }} {{ $etape[2] }} = {{ CompteEstBon::calculer((int) $etape[0], $etape[1], (int) $etape[2]) }}</li>
                    @endforeach
                </ol>
            @endif
        </div>
    @endif
</div>
