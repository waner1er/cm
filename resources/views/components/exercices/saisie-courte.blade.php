{{-- Réponse courte tapée au clavier. Mêmes props que <x-exercices.qcm> (+ `autofocus`, faux quand c'est une sous-question). --}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => [], 'autofocus' => true])

@php
    $id = 'saisie-'.\Illuminate\Support\Str::slug($modele ?? 'apercu-'.md5(json_encode($payload)));
@endphp

<div class="space-y-4">
    <label for="{{ $id }}" class="block text-xl font-semibold">{{ $payload['question'] }}</label>

    <div class="flex items-center gap-3">
        <input
            id="{{ $id }}"
            type="text"
            autocomplete="off"
            autocapitalize="off"
            spellcheck="false"
            class="w-full max-w-xs rounded-xl border-2 border-slate-300 bg-white px-4 py-3 text-lg focus:border-sky-600 focus:outline-none disabled:bg-slate-100"
            @if ($modele) wire:model="{{ $modele }}.texte" @endif
            @if ($solution === null && $modele && $autofocus) autofocus @endif
            @disabled($solution !== null)
            @if (! $modele && $solution !== null) value="{{ $solution['reponses'][0] }}" @elseif ($solution !== null) value="{{ $reponse['texte'] ?? '' }}" @endif
        >
        @if (! empty($payload['unite']))
            <span class="text-lg text-slate-600">{{ $payload['unite'] }}</span>
        @endif
    </div>
</div>
