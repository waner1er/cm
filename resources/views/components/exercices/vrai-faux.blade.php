{{-- Vrai ou faux. Mêmes props et mêmes états que <x-exercices.qcm>. --}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $bonne = isset($solution['valeur']) ? ((bool) $solution['valeur'] ? '1' : '0') : null;
    $choisie = isset($reponse['valeur']) ? (filter_var($reponse['valeur'], FILTER_VALIDATE_BOOLEAN) ? '1' : '0') : null;
    $nom = $modele ? "{$modele}-valeur" : 'apercu-'.md5(json_encode($payload));
@endphp

<fieldset>
    <legend class="mb-5 text-xl font-bold">{{ $payload['affirmation'] }}</legend>

    <div class="grid grid-cols-2 gap-3">
        @foreach (['1' => 'Vrai', '0' => 'Faux'] as $valeur => $libelle)
            @php
                $valeur = (string) $valeur;
                $etat = match (true) {
                    $bonne === null => null,
                    $valeur === $bonne => $choisie === $valeur ? 'juste' : 'correction',
                    $valeur === $choisie => 'pasencore',
                    default => null,
                };
            @endphp
            <label wire:key="valeur-{{ $valeur }}" class="option justify-center" @if ($etat) data-etat="{{ $etat }}" @endif>
                <input
                    type="radio"
                    value="{{ $valeur }}"
                    name="{{ $nom }}"
                    class="sr-only"
                    @if ($modele) wire:model="{{ $modele }}.valeur" @endif
                    @disabled($solution !== null)
                    @checked($choisie === $valeur)
                >
                @if ($etat === 'correction')
                    <span class="surligne">{{ $libelle }}</span>
                @else
                    <span>{{ $libelle }}</span>
                @endif
                <x-enfant.etat :etat="$etat" />
            </label>
        @endforeach
    </div>
</fieldset>
