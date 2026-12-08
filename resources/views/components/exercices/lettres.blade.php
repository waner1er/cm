{{--
    Lettres mélangées (composant Alpine `lettres`) : toucher les lettres dans l'ordre pour écrire le mot.
    Après correction (ou en aperçu) : le mot écrit et le mot attendu. Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Melangeur;

    $lettres = array_map(fn (int $i): string => $payload['lettres'][$i], Melangeur::ordre(count($payload['lettres']), $payload, $payload['lettres']));
    $saisie = $modele !== null && $solution === null;
    $ecrit = $modele === null ? ($solution['mot'] ?? '') : (string) ($reponse['mot'] ?? '');
    $juste = $solution !== null && mb_strtolower($ecrit) === mb_strtolower($solution['mot']);
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    @if ($saisie)
        <div wire:ignore wire:key="lettres-saisie" x-data="lettres({ modele: @js($modele), lettres: @js($lettres) })" class="flex flex-col items-center gap-5">
            <div class="flex flex-wrap justify-center gap-2" aria-live="polite" aria-label="Mot en cours">
                <template x-for="(lettre, i) in lettres" :key="i">
                    <span class="case case--lettre" x-text="utilisees[i] !== undefined ? lettres[utilisees[i]] : ''"></span>
                </template>
            </div>

            <div class="flex flex-wrap justify-center gap-2" role="group" aria-label="Lettres à placer">
                <template x-for="(lettre, i) in lettres" :key="i">
                    <button type="button" class="touche-lettre" x-on:click="prendre(i)" x-bind:disabled="utilisees.includes(i)" x-text="lettre"></button>
                </template>
            </div>

            <div class="flex gap-2">
                <button type="button" class="bouton bouton--calme" x-on:click="retirer()">⌫ Retirer</button>
                <button type="button" class="bouton bouton--calme" x-on:click="effacer()">Tout effacer</button>
            </div>
        </div>
    @else
        <div wire:key="lettres-corrige" class="flex flex-col items-center gap-3">
            <div class="flex flex-wrap justify-center gap-2" @if ($solution) data-etat="{{ $modele === null ? 'correction' : ($juste ? 'juste' : 'pasencore') }}" @endif>
                @foreach (mb_str_split($ecrit) as $lettre)
                    <span class="case case--lettre" @if ($solution) data-etat="{{ $modele === null ? 'correction' : ($juste ? 'juste' : 'pasencore') }}" @endif>{{ $lettre }}</span>
                @endforeach
            </div>
            @if ($solution && ! $juste && $modele !== null)
                <p>Le mot : <span class="surligne font-bold">{{ $solution['mot'] }}</span></p>
            @endif
        </div>
    @endif
</div>
