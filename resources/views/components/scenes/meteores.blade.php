{{--
    Scène de réponse courte : la question descend sur un météore ; la réponse tapée (Entrée) le fait éclater.
    Avec un chrono, le météore touche le sol à la fin du temps ; sans chrono, il s'arrête au-dessus du sol.
    Même réponse et mêmes états que <x-exercices.saisie-courte> (`texte`).
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => [], 'chrono' => null])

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
    $lettres = max(4, min(10, mb_strlen((string) ($attendue ?? '')) + 3));
    $question = preg_replace('/^(Combien font|Calcule|Combien fait) /u', '', rtrim($payload['question'], ' ?'));
@endphp

<div class="scene" data-decor="meteores">
    <div class="scene-plateau" x-data="scene()">
        <x-scenes.fond decor="meteores" />

        <div class="scene-meteore" style="--duree: {{ $chrono ?: 30 }}s" data-avec-chrono="{{ $chrono ? 'oui' : 'non' }}" @if ($etat) data-etat="{{ $etat }}" @endif>
            <x-scenes.pixel nom="meteore" :image="$etat === 'juste' ? 'eclat' : 'vol'" />
            <span class="scene-meteore-texte">{{ $question }}</span>
            <x-enfant.etat :etat="$etat" />
        </div>

        <div class="scene-poste">
            <label for="{{ $id }}" class="sr-only">{{ $payload['question'] }}</label>
            <input
                id="{{ $id }}"
                type="text"
                inputmode="decimal"
                autocomplete="off"
                autocapitalize="off"
                spellcheck="false"
                class="trou"
                style="--lettres: {{ $lettres }}"
                @if ($etat) data-etat="{{ $etat }}" @endif
                @if ($modele) wire:model="{{ $modele }}.texte" @endif
                @if ($solution === null && $modele) autofocus x-data x-init="$nextTick(() => $el.focus())" @endif
                @disabled($solution !== null)
                @if (! $modele && $solution !== null) value="{{ $attendue }}" @elseif ($solution !== null) value="{{ $reponse['texte'] ?? '' }}" @endif
            >
            @if (! empty($payload['unite']))
                <span>{{ $payload['unite'] }}</span>
            @endif
        </div>
    </div>

    @if ($juste === false)
        <p class="mt-3 text-lg"><span class="sr-only">Réponse attendue :</span> {{ $question }} = <span class="surligne font-bold">{{ $attendue }}</span></p>
    @elseif ($solution === null && $modele)
        <p class="mt-3 text-sm text-encre-douce">Tape la réponse et appuie sur Entrée pour faire éclater le météore.</p>
    @endif
</div>
