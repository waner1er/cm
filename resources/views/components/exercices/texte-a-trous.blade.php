{{--
    Texte à trous : un champ (ou une liste déroulante si `choix` est donné) par marqueur ___.
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $morceaux = \App\Exercises\Types\TexteATrous::morceaux($payload['texte']);
    $classesChamp = 'mx-1 inline-block rounded-lg border-2 border-slate-300 bg-white px-2 py-1 text-lg focus:border-sky-600 focus:outline-none disabled:bg-slate-100';
@endphp

<div class="space-y-4">
    @if (! empty($payload['consigne']))
        <p class="text-xl font-semibold">{{ $payload['consigne'] }}</p>
    @endif

    <p class="text-lg leading-loose">
        @foreach ($morceaux as $position => $morceau)
            {!! nl2br(e($morceau), false) !!}
            @if (! $loop->last)
                @php
                    $choix = $payload['choix'][$position] ?? null;
                    $attendu = ! $modele && $solution !== null ? ($solution['trous'][$position][0] ?? '') : null;
                @endphp

                @if ($choix)
                    <select
                        wire:key="trou-{{ $position }}"
                        aria-label="Trou {{ $position + 1 }}"
                        class="{{ $classesChamp }}"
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
                        size="8"
                        autocomplete="off"
                        autocapitalize="off"
                        spellcheck="false"
                        aria-label="Trou {{ $position + 1 }}"
                        class="{{ $classesChamp }}"
                        @if ($modele) wire:model="{{ $modele }}.trous.{{ $position }}" @endif
                        @disabled($solution !== null)
                        @if ($attendu !== null) value="{{ $attendu }}" @endif
                    >
                @endif
            @endif
        @endforeach
    </p>
</div>
