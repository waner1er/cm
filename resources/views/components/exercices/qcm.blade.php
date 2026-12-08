{{--
    QCM. `modele` : préfixe wire:model de la réponse (null = aperçu sans saisie).
    `solution` : fournie après correction (ou en aperçu) pour marquer les choix :
    choix juste (juste), mauvais choix (pas encore), bonne réponse non choisie (correction).
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $bonne = isset($solution['index']) ? (int) $solution['index'] : null;
    $choisie = isset($reponse['index']) ? (int) $reponse['index'] : null;
    $nom = $modele ? "{$modele}-index" : 'apercu-'.md5(json_encode($payload));
@endphp

<fieldset>
    <legend class="mb-5 text-xl font-bold">{{ $payload['question'] }}</legend>

    <div class="grid gap-3 sm:grid-cols-2">
        @foreach ($payload['choix'] as $index => $choix)
            @php
                $etat = match (true) {
                    $bonne === null => null,
                    $index === $bonne => $choisie === $index ? 'juste' : 'correction',
                    $index === $choisie => 'pasencore',
                    default => null,
                };
            @endphp
            <label wire:key="choix-{{ $index }}" class="option" @if ($etat) data-etat="{{ $etat }}" @endif>
                <input
                    type="radio"
                    value="{{ $index }}"
                    name="{{ $nom }}"
                    class="sr-only"
                    @if ($modele) wire:model="{{ $modele }}.index" @endif
                    @disabled($solution !== null)
                    @checked($choisie === $index)
                >
                <span class="option-lettre" aria-hidden="true">{{ chr(65 + $index) }}</span>
                {{ \App\Support\Imagier::svg($choix) }}
                <span class="flex-1">
                    @if ($etat === 'correction')
                        <span class="surligne">{{ $choix }}</span>
                    @else
                        {{ $choix }}
                    @endif
                </span>
                <x-enfant.etat :etat="$etat" />
            </label>
        @endforeach
    </div>
</fieldset>
