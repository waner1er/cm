{{--
    Texte à trous : un champ (ou une liste déroulante si `choix` est donné) par marqueur ___.
    Après correction, chaque trou est juste ou « pas encore », avec la réponse attendue surlignée à côté.
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Normaliseur;

    $morceaux = \App\Exercises\Types\TexteATrous::morceaux($payload['texte']);
    $ignorerAccents = (bool) ($solution['ignorer_accents'] ?? false);
    $corrige = $modele !== null && $solution !== null;
@endphp

<div class="flex flex-col gap-4">
    @if (! empty($payload['consigne']))
        <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>
    @endif

    <p class="text-lg leading-[2.4]">
        @foreach ($morceaux as $position => $morceau)
            {!! nl2br(e($morceau), false) !!}
            @if (! $loop->last)
                @php
                    $choix = $payload['choix'][$position] ?? null;
                    $acceptees = $solution['trous'][$position] ?? [];
                    $attendu = ! $modele && $solution !== null ? ($acceptees[0] ?? '') : null;
                    $juste = $corrige ? Normaliseur::correspond((string) ($reponse['trous'][$position] ?? ''), $acceptees, $ignorerAccents) : null;
                    $etat = match ($juste) {
                        true => 'juste',
                        false => 'pasencore',
                        null => $attendu !== null ? 'correction' : null,
                    };
                    $lettres = max(4, min(18, max([mb_strlen((string) ($acceptees[0] ?? '')) + 2, ...array_map(fn (string $option): int => mb_strlen($option) + 3, $choix ?? [])])));
                @endphp

                @if ($choix)
                    <select
                        wire:key="trou-{{ $position }}"
                        aria-label="Trou {{ $position + 1 }}"
                        class="trou"
                        style="--lettres: {{ $lettres }}"
                        @if ($etat) data-etat="{{ $etat }}" @endif
                        @if ($modele) wire:model="{{ $modele }}.trous.{{ $position }}" @endif
                        @disabled($solution !== null)
                    >
                        <option value="">…</option>
                        @foreach ($choix as $option)
                            <option value="{{ $option }}" @selected($attendu === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                @else
                    <input
                        wire:key="trou-{{ $position }}"
                        type="text"
                        autocomplete="off"
                        autocapitalize="off"
                        spellcheck="false"
                        aria-label="Trou {{ $position + 1 }}"
                        class="trou"
                        style="--lettres: {{ $lettres }}"
                        @if ($etat) data-etat="{{ $etat }}" @endif
                        @if ($modele) wire:model="{{ $modele }}.trous.{{ $position }}" @endif
                        @disabled($solution !== null)
                        @if ($attendu !== null) value="{{ $attendu }}" @endif
                    >
                @endif
                @if ($juste === false)
                    <span class="sr-only">Réponse attendue :</span>
                    <span class="surligne font-bold">{{ $acceptees[0] }}</span>
                @endif
            @endif
        @endforeach
    </p>
</div>
