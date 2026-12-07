{{--
    Classement par glisser-déposer : dans des catégories, ou dans le bon ordre. Mêmes props que <x-exercices.qcm>.
    Pendant la saisie, SortableJS déplace les éléments (zone ignorée par Livewire) ;
    après correction (ou en aperçu), rendu fixe coloré à partir de la réponse ou de la solution.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Melangeur;
    use App\Exercises\Types\Classement;

    $parCategories = Classement::parCategories($payload);
    $melange = Melangeur::ordre(count($payload['elements']), $payload);
    $saisie = $modele !== null && $solution === null;
    $apercu = $modele === null && $solution !== null;
    $classesElement = 'select-none rounded-lg border-2 bg-white px-3 py-2 text-lg shadow-sm';
    $colonnes = match (count($payload['categories'] ?? [])) {
        3 => 'sm:grid-cols-3',
        4 => 'sm:grid-cols-2 lg:grid-cols-4',
        default => 'sm:grid-cols-2',
    };
@endphp

<div class="space-y-4">
    <p class="text-xl font-semibold">{{ $payload['consigne'] }}</p>

    @if ($saisie)
        <div wire:ignore wire:key="classement-saisie" x-data="glisserDeposer({ modele: @js($modele) })" class="space-y-4">
            @if ($parCategories)
                <div
                    data-zone
                    data-vide="Tout est rangé !"
                    class="flex min-h-16 flex-wrap content-start gap-2 rounded-xl border-2 border-dashed border-slate-300 p-3 before:text-slate-400 before:content-[attr(data-vide)] has-[[data-element]]:before:hidden"
                >
                    @foreach ($melange as $element)
                        <div data-element="{{ $element }}" class="{{ $classesElement }} cursor-grab border-slate-300">{{ $payload['elements'][$element] }}</div>
                    @endforeach
                </div>

                <div class="grid gap-3 {{ $colonnes }}">
                    @foreach ($payload['categories'] as $categorie => $libelle)
                        <div class="rounded-xl border-2 border-sky-200 bg-sky-50 p-3">
                            <p class="mb-2 font-semibold text-sky-900">{{ $libelle }}</p>
                            <div
                                data-zone
                                data-cible="categories.{{ $categorie }}"
                                data-vide="Dépose ici"
                                class="flex min-h-24 flex-col gap-2 before:text-sm before:text-slate-400 before:content-[attr(data-vide)] has-[[data-element]]:before:hidden"
                            ></div>
                        </div>
                    @endforeach
                </div>
            @else
                @if (! empty($payload['debut']))
                    <p class="text-sm font-medium text-slate-600">↑ {{ $payload['debut'] }}</p>
                @endif

                <ol data-zone data-cible="ordre" class="space-y-2">
                    @foreach ($melange as $element)
                        <li data-element="{{ $element }}" class="{{ $classesElement }} flex cursor-grab items-center gap-3 border-slate-300">
                            <span aria-hidden="true" class="text-slate-400">⠿</span>
                            {{ $payload['elements'][$element] }}
                        </li>
                    @endforeach
                </ol>

                @if (! empty($payload['fin']))
                    <p class="text-sm font-medium text-slate-600">↓ {{ $payload['fin'] }}</p>
                @endif
            @endif

            <p class="text-sm text-slate-500">Fais glisser les étiquettes avec la souris ou le doigt.</p>
        </div>
    @else
        <div wire:key="classement-corrige" class="space-y-4">
            @if ($parCategories)
                @php
                    $placement = $apercu
                        ? array_map(intval(...), $solution['affectation'])
                        : Classement::placement($reponse);
                @endphp

                <div class="grid gap-3 {{ $colonnes }}">
                    @foreach ($payload['categories'] as $categorie => $libelle)
                        <div class="rounded-xl border-2 border-sky-200 bg-sky-50 p-3">
                            <p class="mb-2 font-semibold text-sky-900">{{ $libelle }}</p>
                            <div class="flex flex-col gap-2">
                                @foreach ($melange as $element)
                                    @continue(($placement[$element] ?? null) !== $categorie)
                                    @php
                                        $juste = $solution === null ? null : (int) $solution['affectation'][$element] === $categorie;
                                    @endphp
                                    <div @class([
                                        $classesElement,
                                        'border-slate-300' => $juste === null,
                                        'border-green-600 bg-green-50' => $juste === true,
                                        'border-red-500 bg-red-50 line-through' => $juste === false,
                                    ])>{{ $payload['elements'][$element] }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                @php
                    $affiche = $apercu
                        ? array_map(intval(...), $solution['ordre'])
                        : (empty($reponse['ordre']) ? $melange : array_map(intval(...), array_values($reponse['ordre'])));
                @endphp

                @if (! empty($payload['debut']))
                    <p class="text-sm font-medium text-slate-600">↑ {{ $payload['debut'] }}</p>
                @endif

                <ol class="space-y-2">
                    @foreach ($affiche as $position => $element)
                        @php
                            $juste = $solution === null ? null : (int) ($solution['ordre'][$position] ?? -1) === $element;
                        @endphp
                        <li @class([
                            $classesElement,
                            'border-slate-300' => $juste === null,
                            'border-green-600 bg-green-50' => $juste === true,
                            'border-amber-500 bg-amber-50' => $juste === false,
                        ])>{{ $payload['elements'][$element] ?? '?' }}</li>
                    @endforeach
                </ol>

                @if (! empty($payload['fin']))
                    <p class="text-sm font-medium text-slate-600">↓ {{ $payload['fin'] }}</p>
                @endif
            @endif
        </div>
    @endif
</div>
