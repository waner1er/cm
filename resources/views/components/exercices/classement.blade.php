{{--
    Classement par glisser-déposer : dans des catégories, ou dans le bon ordre. Mêmes props que <x-exercices.qcm>.
    Pendant la saisie, SortableJS déplace les éléments (zone ignorée par Livewire) ;
    après correction (ou en aperçu), rendu fixe : chaque étiquette est juste ou « pas encore ».
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Melangeur;
    use App\Exercises\Types\Classement;

    $parCategories = Classement::parCategories($payload);
    $melange = Melangeur::ordre(count($payload['elements']), $payload);
    $saisie = $modele !== null && $solution === null;
    $apercu = $modele === null && $solution !== null;
    $classesVide = 'before:text-sm before:text-encre-douce before:content-[attr(data-vide)] has-[[data-element]]:before:hidden';
    $classesCategorie = 'rounded-cadre bg-surface-2 p-3';
    $colonnes = match (count($payload['categories'] ?? [])) {
        3 => 'sm:grid-cols-3',
        4 => 'sm:grid-cols-2 lg:grid-cols-4',
        default => 'sm:grid-cols-2',
    };
    $etat = fn (?bool $juste): ?string => match ($juste) {
        null => null,
        true => $apercu ? 'correction' : 'juste',
        false => 'pasencore',
    };
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    @if ($saisie)
        <div wire:ignore wire:key="classement-saisie" x-data="glisserDeposer({ modele: @js($modele) })" class="flex flex-col gap-4">
            @if ($parCategories)
                <div data-zone data-vide="Tout est rangé !" class="depot flex flex-wrap content-start gap-3 {{ $classesVide }}">
                    @foreach ($melange as $element)
                        <div data-element="{{ $element }}" class="etiquette-mobile select-none">{{ \App\Support\Imagier::svg($payload['elements'][$element]) }}{{ $payload['elements'][$element] }}</div>
                    @endforeach
                </div>

                <div class="grid gap-3 {{ $colonnes }}">
                    @foreach ($payload['categories'] as $categorie => $libelle)
                        <div class="{{ $classesCategorie }}">
                            <p class="etiquette mb-2">{{ $libelle }}</p>
                            <div
                                data-zone
                                data-cible="categories.{{ $categorie }}"
                                data-vide="Dépose ici"
                                class="depot flex min-h-24 flex-col items-start gap-2 bg-surface {{ $classesVide }}"
                            ></div>
                        </div>
                    @endforeach
                </div>
            @else
                @if (! empty($payload['debut']))
                    <p class="etiquette">↑ {{ $payload['debut'] }}</p>
                @endif

                <ol data-zone data-cible="ordre" class="flex flex-col items-stretch gap-2">
                    @foreach ($melange as $element)
                        <li data-element="{{ $element }}" class="etiquette-mobile select-none">
                            <span aria-hidden="true" class="text-encre-douce">⠿</span>
                            {{ \App\Support\Imagier::svg($payload['elements'][$element]) }}
                            {{ $payload['elements'][$element] }}
                        </li>
                    @endforeach
                </ol>

                @if (! empty($payload['fin']))
                    <p class="etiquette">↓ {{ $payload['fin'] }}</p>
                @endif
            @endif

            <p class="text-sm text-encre-douce">Fais glisser les étiquettes avec la souris ou le doigt.</p>
        </div>
    @else
        <div wire:key="classement-corrige" class="flex flex-col gap-4">
            @if ($parCategories)
                @php
                    $placement = $apercu
                        ? array_map(intval(...), $solution['affectation'])
                        : Classement::placement($reponse);
                @endphp

                <div class="grid gap-3 {{ $colonnes }}">
                    @foreach ($payload['categories'] as $categorie => $libelle)
                        <div class="{{ $classesCategorie }}">
                            <p class="etiquette mb-2">{{ $libelle }}</p>
                            <div class="flex flex-col items-start gap-2">
                                @foreach ($melange as $element)
                                    @continue(($placement[$element] ?? null) !== $categorie)
                                    @php
                                        $etatElement = $etat($solution === null ? null : (int) $solution['affectation'][$element] === $categorie);
                                    @endphp
                                    <div class="etiquette-mobile cursor-default" @if ($etatElement) data-etat="{{ $etatElement }}" @endif>
                                        {{ \App\Support\Imagier::svg($payload['elements'][$element]) }}
                                        {{ $payload['elements'][$element] }}
                                        <x-enfant.etat :etat="$etatElement" />
                                    </div>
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
                    <p class="etiquette">↑ {{ $payload['debut'] }}</p>
                @endif

                <ol class="flex flex-col items-stretch gap-2">
                    @foreach ($affiche as $position => $element)
                        @php
                            $etatElement = $etat($solution === null ? null : (int) ($solution['ordre'][$position] ?? -1) === $element);
                        @endphp
                        <li class="etiquette-mobile cursor-default" @if ($etatElement) data-etat="{{ $etatElement }}" @endif>
                            {{ \App\Support\Imagier::svg($payload['elements'][$element] ?? null) }}
                            <span class="flex-1">{{ $payload['elements'][$element] ?? '?' }}</span>
                            <x-enfant.etat :etat="$etatElement" />
                        </li>
                    @endforeach
                </ol>

                @if (! empty($payload['fin']))
                    <p class="etiquette">↓ {{ $payload['fin'] }}</p>
                @endif
            @endif
        </div>
    @endif
</div>
