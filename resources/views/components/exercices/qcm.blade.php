{{--
    QCM. `modele` : préfixe wire:model de la réponse (null = aperçu sans saisie).
    `solution` : fournie après correction (ou en aperçu) pour colorer les choix.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $bonne = $solution['index'] ?? null;
    $choisie = isset($reponse['index']) ? (int) $reponse['index'] : null;
@endphp

<fieldset class="space-y-4">
    <legend class="text-xl font-semibold">{{ $payload['question'] }}</legend>

    <div class="grid gap-3 sm:grid-cols-2">
        @foreach ($payload['choix'] as $index => $choix)
            <label
                wire:key="choix-{{ $index }}"
                @class([
                    'flex cursor-pointer items-center gap-3 rounded-xl border-2 bg-white p-4 text-lg has-checked:border-sky-600 has-checked:bg-sky-50',
                    'border-slate-200' => $bonne === null || ($index !== $bonne && $index !== $choisie),
                    'border-green-600! bg-green-50!' => $bonne !== null && $index === $bonne,
                    'border-red-500! bg-red-50!' => $bonne !== null && $index === $choisie && $index !== $bonne,
                ])
            >
                <input
                    type="radio"
                    value="{{ $index }}"
                    class="size-5 accent-sky-600"
                    @if ($modele) wire:model="{{ $modele }}.index" name="{{ $modele }}-index" @else name="apercu-{{ md5(json_encode($payload)) }}" @endif
                    @disabled($solution !== null)
                    @checked($choisie === $index)
                >
                <span>{{ $choix }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
