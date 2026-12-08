{{--
    Appariement : glisser une étiquette de droite en face de chaque élément de gauche (une seule par case ;
    déposer sur une case pleine échange les étiquettes). Après correction, chaque étiquette posée est juste
    ou « pas encore », avec la bonne étiquette surlignée à côté. Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $melange = \App\Exercises\Melangeur::ordre(count($payload['droite']), $payload);
    $saisie = $modele !== null && $solution === null;
    $apercu = $modele === null && $solution !== null;
    $classesGauche = 'rounded-cadre bg-surface-2 px-4 py-3 text-lg font-bold';
    $classesVide = 'before:px-2 before:text-sm before:font-normal before:text-encre-douce before:content-[attr(data-vide)] has-[[data-element]]:before:hidden';
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    @if ($saisie)
        <div wire:ignore wire:key="appariement-saisie" x-data="glisserDeposer({ modele: @js($modele) })" class="flex flex-col gap-4">
            <div class="flex flex-col gap-3">
                @foreach ($payload['gauche'] as $gauche => $texte)
                    <div class="grid grid-cols-2 items-center gap-3">
                        <p class="{{ $classesGauche }} flex items-center gap-3">{{ \App\Support\Imagier::svg($texte) }}{{ $texte }}</p>
                        <div
                            data-zone
                            data-unique
                            data-cible="paires.{{ $gauche }}"
                            data-vide="Dépose ici"
                            class="depot flex items-center *:w-full {{ $classesVide }}"
                        ></div>
                    </div>
                @endforeach
            </div>

            <div data-zone class="depot flex flex-wrap content-start gap-3">
                @foreach ($melange as $droite)
                    <div data-element="{{ $droite }}" class="etiquette-mobile select-none">{{ $payload['droite'][$droite] }}</div>
                @endforeach
            </div>

            <p class="text-sm text-encre-douce">Fais glisser chaque étiquette en face du bon élément.</p>
        </div>
    @else
        <div wire:key="appariement-corrige" class="flex flex-col gap-3">
            @foreach ($payload['gauche'] as $gauche => $texte)
                @php
                    $bonne = isset($solution['paires'][$gauche]) ? (int) $solution['paires'][$gauche] : null;
                    $choisie = $apercu ? $bonne : (isset($reponse['paires'][$gauche]) ? (int) $reponse['paires'][$gauche] : null);
                    $etat = match (true) {
                        $bonne === null => null,
                        $apercu => 'correction',
                        $choisie === $bonne => 'juste',
                        default => 'pasencore',
                    };
                @endphp
                <div class="grid grid-cols-2 items-center gap-3">
                    <p class="{{ $classesGauche }} flex items-center gap-3">{{ \App\Support\Imagier::svg($texte) }}{{ $texte }}</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="etiquette-mobile cursor-default" @if ($etat) data-etat="{{ $etat }}" @endif>
                            {{ $choisie === null ? '…' : $payload['droite'][$choisie] ?? '?' }}
                            <x-enfant.etat :etat="$etat" />
                        </p>
                        @if ($etat === 'pasencore')
                            <span><span class="sr-only">Bonne réponse :</span> <span class="surligne font-bold">{{ $payload['droite'][$bonne] ?? '' }}</span></span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
