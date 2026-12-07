{{-- Vrai ou faux. Mêmes props que <x-exercices.qcm>. --}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $bonne = isset($solution['valeur']) ? ((bool) $solution['valeur'] ? '1' : '0') : null;
    $choisie = isset($reponse['valeur']) ? (filter_var($reponse['valeur'], FILTER_VALIDATE_BOOLEAN) ? '1' : '0') : null;
@endphp

<fieldset class="space-y-4">
    <legend class="text-xl font-semibold">{{ $payload['affirmation'] }}</legend>

    <div class="grid grid-cols-2 gap-3">
        @foreach (['1' => 'Vrai', '0' => 'Faux'] as $valeur => $libelle)
            <label
                wire:key="valeur-{{ $valeur }}"
                @class([
                    'flex cursor-pointer items-center justify-center gap-3 rounded-xl border-2 bg-white p-4 text-lg font-semibold has-checked:border-sky-600 has-checked:bg-sky-50',
                    'border-slate-200' => $bonne === null || ($valeur !== $bonne && $valeur !== $choisie),
                    'border-green-600! bg-green-50!' => $bonne !== null && $valeur === $bonne,
                    'border-red-500! bg-red-50!' => $bonne !== null && $valeur === $choisie && $valeur !== $bonne,
                ])
            >
                <input
                    type="radio"
                    value="{{ $valeur }}"
                    class="size-5 accent-sky-600"
                    @if ($modele) wire:model="{{ $modele }}.valeur" name="{{ $modele }}-valeur" @else name="apercu-{{ md5(json_encode($payload)) }}" @endif
                    @disabled($solution !== null)
                    @checked($choisie === $valeur)
                >
                <span>{{ $libelle }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
