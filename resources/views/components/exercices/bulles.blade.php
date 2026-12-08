{{--
    Bulles à toucher : chaque bulle est une case à cocher ; la liste des bulles touchées vit dans Alpine
    (zone ignorée par Livewire) et part avec « Valider ».
    Après correction : bulle juste (bien touchée), pas encore (touchée à tort), correction (oubliée).
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Melangeur;
    use App\Exercises\Types\Bulles;

    $ordre = Melangeur::ordre(count($payload['bulles']), $payload);
    $bonnes = isset($solution['bonnes']) ? array_map(intval(...), $solution['bonnes']) : null;
    $choisies = $modele === null && $solution !== null ? $bonnes : Bulles::choisies($reponse);
    $apercu = $modele === null;
    $saisie = $modele !== null && $solution === null;
@endphp

<fieldset class="flex flex-col gap-5">
    <legend class="mb-5 text-xl font-bold">{{ $payload['consigne'] }}</legend>

    <div
        class="bulles-jeu"
        wire:key="bulles-{{ $saisie ? 'saisie' : 'corrige' }}"
        @if ($saisie)
            wire:ignore
            x-data="{ choisies: [] }"
            x-effect="$wire.$set(@js($modele.'.choisies'), choisies.map(Number), false)"
        @endif
    >
        @foreach ($ordre as $rang => $index)
            @php
                $choisie = in_array($index, $choisies, true);
                $etat = match (true) {
                    $bonnes === null => null,
                    in_array($index, $bonnes, true) => $choisie && ! $apercu ? 'juste' : 'correction',
                    $choisie => 'pasencore',
                    default => null,
                };
            @endphp
            <label class="bulle-jeu" style="--rang: {{ $rang }}" @if ($etat) data-etat="{{ $etat }}" @endif>
                <input
                    type="checkbox"
                    value="{{ $index }}"
                    class="sr-only"
                    @if ($saisie) x-model="choisies" @endif
                    @disabled(! $saisie)
                    @checked($choisie)
                >
                {{ \App\Support\Imagier::svg($payload['bulles'][$index]) }}
                <span>{{ $payload['bulles'][$index] }}</span>
                <x-enfant.etat :etat="$etat" />
            </label>
        @endforeach
    </div>

    @if ($solution === null)
        <p class="text-sm text-encre-douce">Touche toutes les bonnes bulles, puis valide. Touche une bulle une deuxième fois pour la relâcher.</p>
    @endif
</fieldset>
