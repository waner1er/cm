{{--
    Pyramide de briques : chaque brique vaut la somme des deux du dessous. Champs liés à `reponse.cases.{etage}-{rang}`.
    Affichage du sommet vers la base. Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $cases = (array) ($reponse['cases'] ?? []);
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    <div class="flex flex-col items-center gap-1.5" role="group" aria-label="Pyramide de briques">
        @foreach (array_reverse($payload['etages'], true) as $etage => $briques)
            <div class="flex gap-1.5">
                @foreach ($briques as $rang => $valeur)
                    @if ($valeur !== null)
                        <span class="case case--brique case--donnee grid place-items-center">{{ $valeur }}</span>
                    @else
                        @php
                            $cle = "{$etage}-{$rang}";
                            $attendue = $solution['etages'][$etage][$rang] ?? null;
                            $donnee = $modele === null ? $attendue : ($cases[$cle] ?? null);
                            $etat = match (true) {
                                $solution === null => null,
                                $modele === null => 'correction',
                                is_numeric($donnee) && (int) $donnee === (int) $attendue => 'juste',
                                default => 'pasencore',
                            };
                        @endphp
                        <span class="relative">
                            <input
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                maxlength="4"
                                aria-label="Brique {{ $etage + 1 }}-{{ $rang + 1 }}"
                                class="case case--brique"
                                @if ($etat) data-etat="{{ $etat }}" @endif
                                @if ($modele && $solution === null) wire:model="{{ $modele }}.cases.{{ $cle }}" @else value="{{ $donnee }}" disabled @endif
                            >
                            @if ($etat === 'pasencore')
                                <span class="absolute -top-2.5 -right-2.5 z-10 rounded-full bg-(--juste) px-1.5 text-xs font-bold text-white" title="Réponse attendue">{{ $attendue }}</span>
                            @endif
                        </span>
                    @endif
                @endforeach
            </div>
        @endforeach
    </div>
</div>
