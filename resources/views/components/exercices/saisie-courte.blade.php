{{--
    Réponse courte tapée au clavier. Mêmes props que <x-exercices.qcm> (+ `autofocus`, faux quand c'est une sous-question).
    Après correction : le champ est juste ou « pas encore », et la réponse attendue est surlignée à côté.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => [], 'autofocus' => true])

@php
    $id = 'saisie-'.\Illuminate\Support\Str::slug($modele ?? 'apercu-'.md5(json_encode($payload)));
    $attendue = $solution['reponses'][0] ?? null;
    $juste = $modele !== null && $solution !== null
        ? \App\Exercises\Normaliseur::correspond((string) ($reponse['texte'] ?? ''), $solution['reponses'], (bool) ($solution['ignorer_accents'] ?? false))
        : null;
    $etat = match ($juste) {
        true => 'juste',
        false => 'pasencore',
        null => $modele === null && $solution !== null ? 'correction' : null,
    };
    $lettres = max(6, min(24, mb_strlen((string) ($attendue ?? '')) + 4));
@endphp

<div class="flex flex-col gap-4">
    <label for="{{ $id }}" class="text-xl font-bold">{{ $payload['question'] }}</label>

    <div class="flex flex-wrap items-center gap-3 text-lg">
        <input
            id="{{ $id }}"
            type="text"
            autocomplete="off"
            autocapitalize="off"
            spellcheck="false"
            class="trou max-w-full"
            style="--lettres: {{ $lettres }}"
            @if ($etat) data-etat="{{ $etat }}" @endif
            @if ($modele) wire:model="{{ $modele }}.texte" @endif
            @if ($solution === null && $modele && $autofocus) autofocus x-data x-init="$nextTick(() => $el.focus())" @endif
            @disabled($solution !== null)
            @if (! $modele && $solution !== null) value="{{ $attendue }}" @elseif ($solution !== null) value="{{ $reponse['texte'] ?? '' }}" @endif
        >
        @if (! empty($payload['unite']))
            <span>{{ $payload['unite'] }}</span>
        @endif
        @if ($juste === false)
            <span><span class="sr-only">Réponse attendue :</span> <span class="surligne font-bold">{{ $attendue }}</span></span>
        @endif
    </div>
</div>
