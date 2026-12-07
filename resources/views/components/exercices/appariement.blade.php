{{--
    Appariement : glisser une étiquette de droite en face de chaque élément de gauche (une seule par case ;
    déposer sur une case pleine échange les étiquettes). Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $melange = \App\Exercises\Melangeur::ordre(count($payload['droite']), $payload);
    $saisie = $modele !== null && $solution === null;
    $apercu = $modele === null && $solution !== null;
    $classesEtiquette = 'select-none rounded-lg border-2 bg-white px-3 py-2 text-lg shadow-sm';
@endphp

<div class="space-y-4">
    <p class="text-xl font-semibold">{{ $payload['consigne'] }}</p>

    @if ($saisie)
        <div wire:ignore wire:key="appariement-saisie" x-data="glisserDeposer({ modele: @js($modele) })" class="space-y-4">
            <div class="space-y-2">
                @foreach ($payload['gauche'] as $gauche => $texte)
                    <div class="grid grid-cols-2 items-center gap-3">
                        <p class="rounded-lg bg-sky-50 px-3 py-2 text-lg font-medium text-sky-900">{{ $texte }}</p>
                        <div
                            data-zone
                            data-unique
                            data-cible="paires.{{ $gauche }}"
                            data-vide="Dépose ici"
                            class="flex min-h-12 items-center rounded-lg border-2 border-dashed border-slate-300 before:px-3 before:text-sm before:text-slate-400 before:content-[attr(data-vide)] has-[[data-element]]:border-transparent has-[[data-element]]:before:hidden *:w-full"
                        ></div>
                    </div>
                @endforeach
            </div>

            <div data-zone class="flex min-h-16 flex-wrap content-start gap-2 rounded-xl border-2 border-dashed border-slate-300 p-3">
                @foreach ($melange as $droite)
                    <div data-element="{{ $droite }}" class="{{ $classesEtiquette }} cursor-grab border-slate-300">{{ $payload['droite'][$droite] }}</div>
                @endforeach
            </div>

            <p class="text-sm text-slate-500">Fais glisser chaque étiquette en face du bon élément.</p>
        </div>
    @else
        <div wire:key="appariement-corrige" class="space-y-2">
            @foreach ($payload['gauche'] as $gauche => $texte)
                @php
                    $choisie = $apercu ? (int) $solution['paires'][$gauche] : (isset($reponse['paires'][$gauche]) ? (int) $reponse['paires'][$gauche] : null);
                    $juste = $solution === null || $choisie === null ? null : $choisie === (int) $solution['paires'][$gauche];
                @endphp
                <div class="grid grid-cols-2 items-center gap-3">
                    <p class="rounded-lg bg-sky-50 px-3 py-2 text-lg font-medium text-sky-900">{{ $texte }}</p>
                    <p @class([
                        $classesEtiquette,
                        'border-slate-300' => $juste === null,
                        'border-green-600 bg-green-50' => $juste === true,
                        'border-red-500 bg-red-50 line-through' => $juste === false,
                    ])>{{ $choisie === null ? '…' : $payload['droite'][$choisie] ?? '?' }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>
