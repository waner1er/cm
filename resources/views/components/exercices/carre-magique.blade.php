{{--
    Carré magique 3 × 3 : cases à remplir (champs liés à `reponse.cases.{index}`).
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Types\CarreMagique;

    $grille = $modele === null && $solution !== null ? array_map(intval(...), $solution['grille']) : CarreMagique::grilleDeLaReponse($payload, $reponse);
    $magique = $solution !== null && CarreMagique::estMagique($grille);
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    <div class="mx-auto grid grid-cols-3 gap-2" role="group" aria-label="Carré magique">
        @foreach ($payload['grille'] as $i => $valeur)
            @if ($valeur !== null)
                <span class="case case--donnee grid place-items-center">{{ $valeur }}</span>
            @else
                @php
                    $etat = match (true) {
                        $solution === null => null,
                        $modele === null => 'correction',
                        $magique || $grille[$i] === (int) $solution['grille'][$i] => 'juste',
                        default => 'pasencore',
                    };
                @endphp
                <input
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    maxlength="3"
                    aria-label="Case {{ $i + 1 }}"
                    class="case"
                    @if ($etat) data-etat="{{ $etat }}" @endif
                    @if ($modele && $solution === null) wire:model="{{ $modele }}.cases.{{ $i }}" @else value="{{ $grille[$i] }}" disabled @endif
                >
            @endif
        @endforeach
    </div>

    @if ($solution !== null && ! $magique && $modele !== null)
        <p class="text-center">Une solution : <span class="surligne font-bold">{{ collect($solution['grille'])->chunk(3)->map->implode(' ')->implode(' | ') }}</span></p>
    @endif
</div>
