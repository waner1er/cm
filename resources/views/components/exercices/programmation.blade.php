{{--
    Programmation en blocs : le hamster sur un quadrillage (composant Alpine `programmation`, resources/js/programmation.js).
    Saisie « construire » : palette, programme à assembler, « Lancer » anime le hamster ; zone ignorée par Livewire.
    Saisie « prédire » : le programme est affiché, l'enfant touche la case d'arrivée.
    Après correction (ou en aperçu) : le trajet calculé en PHP est dessiné. Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Programme;
    use App\Exercises\Types\Programmation;

    $taille = 56;
    $marge = 28;
    $grille = $payload['grille'];
    $largeur = (int) $grille['largeur'];
    $hauteur = (int) $grille['hauteur'];
    $murs = array_map(fn (array $case): array => array_map(intval(...), $case), $grille['murs'] ?? []);
    $graines = array_map(fn (array $case): array => array_map(intval(...), $case), $grille['graines'] ?? []);
    $arrivee = isset($grille['arrivee']) ? array_map(intval(...), $grille['arrivee']) : null;
    $depart = ['x' => (int) $payload['depart']['x'], 'y' => (int) $payload['depart']['y'], 'direction' => $payload['depart']['direction']];
    $construire = Programmation::construire($payload);
    $saisie = $modele !== null && $solution === null;
    $apercu = $modele === null && $solution !== null;
    $palette = Programmation::palette($payload);
    $famille = fn (string $bloc): string => match ($bloc) {
        'repeter' => 'boucle',
        'tourner_gauche', 'tourner_droite' => 'rotation',
        default => 'mouvement',
    };
    $noms = collect(Programme::BLOCS)->mapWithKeys(fn (string $bloc): array => [$bloc => [
        'libelle' => Programme::libelle($bloc),
        'symbole' => Programme::symbole($bloc),
        'famille' => $famille($bloc),
    ]])->all();
    $angles = ['haut' => -90, 'droite' => 0, 'bas' => 90, 'gauche' => 180];
    $centre = fn (int $valeur): int => $marge + $valeur * $taille + intdiv($taille, 2);

    // Trajet figé (après correction ou en aperçu).
    $programmeAffiche = match (true) {
        ! $construire => Programme::normaliser($payload['programme']),
        $apercu => Programme::normaliser($solution['programme']),
        default => Programmation::programmeDeLaPalette($payload, $reponse),
    };
    $execution = $saisie ? null : Programme::executer($payload, $programmeAffiche);
    $fin = $execution === null ? [$depart['x'], $depart['y']] : $execution['fin'];
    $directionFin = $execution['direction'] ?? $depart['direction'];
    $choix = $construire ? null : (isset($reponse['case']) ? array_map(intval(...), $reponse['case']) : null);
    $caseAttendue = ! $construire && $solution !== null ? array_map(intval(...), $solution['case']) : null;
    $etatCase = function (int $x, int $y) use ($choix, $caseAttendue, $apercu): ?string {
        if ($caseAttendue === null) {
            return $choix === [$x, $y] ? 'choisi' : null;
        }

        return match (true) {
            $caseAttendue === [$x, $y] && ($apercu || $choix === [$x, $y]) => $apercu ? 'correction' : 'juste',
            $caseAttendue === [$x, $y] => 'correction',
            $choix === [$x, $y] => 'pasencore',
            default => null,
        };
    };
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    <div
        wire:key="programmation-{{ $saisie ? 'saisie' : 'trace' }}"
        @if ($saisie)
            wire:ignore
            x-data="programmation({ modele: @js($modele), mode: @js($payload['mode']), grille: @js(['largeur' => $largeur, 'hauteur' => $hauteur, 'murs' => $murs, 'graines' => $graines, 'arrivee' => $arrivee]), depart: @js($depart), maxBlocs: @js($payload['max_blocs'] ?? null), taille: {{ $taille }}, marge: {{ $marge }} })"
        @endif
        class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]"
    >
        {{-- Plateau --}}
        <div class="flex flex-col gap-2">
            <svg
                viewBox="0 0 {{ $marge + $largeur * $taille + 6 }} {{ $marge + $hauteur * $taille + 6 }}"
                class="plateau w-full max-w-xl select-none"
                role="img"
                aria-label="Quadrillage de {{ $largeur }} colonnes sur {{ $hauteur }} lignes. Le hamster part de la case {{ Programme::nomCase([$depart['x'], $depart['y']]) }}."
            >
                @for ($x = 0; $x < $largeur; $x++)
                    <text x="{{ $centre($x) }}" y="{{ $marge - 9 }}" class="plateau-repere">{{ chr(65 + $x) }}</text>
                @endfor
                @for ($y = 0; $y < $hauteur; $y++)
                    <text x="{{ $marge - 13 }}" y="{{ $centre($y) + 6 }}" class="plateau-repere">{{ $y + 1 }}</text>
                @endfor

                @for ($y = 0; $y < $hauteur; $y++)
                    @for ($x = 0; $x < $largeur; $x++)
                        @php $etat = $saisie ? null : $etatCase($x, $y); @endphp
                        <rect
                            x="{{ $marge + $x * $taille }}"
                            y="{{ $marge + $y * $taille }}"
                            width="{{ $taille }}"
                            height="{{ $taille }}"
                            class="plateau-case"
                            @if ($etat) data-etat="{{ $etat }}" @endif
                            @if ($saisie && ! $construire && ! in_array([$x, $y], $murs, true))
                                role="button"
                                tabindex="0"
                                aria-label="Case {{ Programme::nomCase([$x, $y]) }}"
                                x-on:click="choisir({{ $x }}, {{ $y }})"
                                x-on:keydown.enter.prevent="choisir({{ $x }}, {{ $y }})"
                                x-bind:data-etat="choix && choix[0] === {{ $x }} && choix[1] === {{ $y }} ? 'choisi' : null"
                            @endif
                        />
                    @endfor
                @endfor

                @foreach ($murs as [$x, $y])
                    <rect x="{{ $marge + $x * $taille + 3 }}" y="{{ $marge + $y * $taille + 3 }}" width="{{ $taille - 6 }}" height="{{ $taille - 6 }}" rx="6" class="plateau-mur" />
                @endforeach

                @if ($arrivee)
                    <g transform="translate({{ $centre($arrivee[0]) }} {{ $centre($arrivee[1]) }})" class="plateau-arrivee" pointer-events="none">
                        <circle r="20" />
                        <path d="M -6 14 V -14 L 12 -8 L -6 -2" />
                    </g>
                @endif

                @foreach ($graines as $index => [$x, $y])
                    <g
                        transform="translate({{ $centre($x) }} {{ $centre($y) }})"
                        class="plateau-graine"
                        pointer-events="none"
                        @if ($saisie)
                            x-bind:data-ramassee="ramassees.includes({{ $index }})"
                        @elseif (in_array($index, $execution['ramassees'], true))
                            data-ramassee="true"
                        @endif
                    >
                        <ellipse cx="-5" cy="2" rx="5" ry="8" transform="rotate(-20 -5 2)" />
                        <ellipse cx="6" cy="0" rx="5" ry="8" transform="rotate(25 6 0)" />
                    </g>
                @endforeach

                {{-- Trajet et hamster --}}
                @if ($saisie)
                    <polyline x-bind:points="pointsTrajet" class="plateau-trajet" />
                    <g class="plateau-hamster" x-bind:style="{ transform: transformHamster }" x-bind:data-cogne="cogne">
                        <g transform="translate({{ $taille / 2 }} {{ $taille / 2 }})">
                            <g x-bind:style="{ transform: rotationFleche }" class="plateau-fleche">
                                <path d="M 20 -9 L 31 0 L 20 9 Z" />
                            </g>
                            <image href="{{ asset('images/hamster/portrait.webp') }}" x="-21" y="-21" width="42" height="42" />
                        </g>
                    </g>
                @else
                    @if (count($execution['trajet']) > 1)
                        <polyline
                            points="{{ collect($execution['trajet'])->map(fn (array $case): string => $centre($case[0]).','.$centre($case[1]))->implode(' ') }}"
                            class="plateau-trajet"
                        />
                    @endif
                    <g transform="translate({{ $marge + $fin[0] * $taille + $taille / 2 }} {{ $marge + $fin[1] * $taille + $taille / 2 }})" class="plateau-hamster" @if ($execution['bloque']) data-cogne="true" @endif>
                        <g transform="rotate({{ $angles[$directionFin] }})" class="plateau-fleche">
                            <path d="M 20 -9 L 31 0 L 20 9 Z" />
                        </g>
                        <image href="{{ asset('images/hamster/portrait.webp') }}" x="-21" y="-21" width="42" height="42" />
                    </g>
                @endif
            </svg>

            <p class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-encre-douce">
                @if ($graines !== [])
                    <span><span class="plateau-legende plateau-legende--graine" aria-hidden="true"></span> graine à ramasser</span>
                @endif
                @if ($arrivee)
                    <span><span class="plateau-legende plateau-legende--arrivee" aria-hidden="true"></span> arrivée</span>
                @endif
                @if ($murs !== [])
                    <span><span class="plateau-legende plateau-legende--mur" aria-hidden="true"></span> obstacle</span>
                @endif
            </p>
        </div>

        {{-- Programme --}}
        <div class="flex flex-col gap-3">
            @if ($saisie && $construire)
                <div class="flex flex-col gap-2">
                    <p class="etiquette">Blocs</p>
                    <div class="flex flex-wrap gap-2" role="toolbar" aria-label="Blocs à ajouter">
                        @foreach ($palette as $bloc)
                            <button type="button" class="bloc bloc--{{ $famille($bloc) }}" x-on:click="ajouter('{{ $bloc }}')" x-bind:disabled="enCours">
                                <span aria-hidden="true">{{ Programme::symbole($bloc) }}</span>
                                {{ $bloc === 'repeter' ? 'répéter' : Programme::libelle($bloc) }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="programme flex flex-col gap-2">
                    <p class="etiquette flex flex-wrap justify-between gap-2">
                        <span>Mon programme</span>
                        <span x-bind:data-trop="tropDeBlocs">
                            <span x-text="nombreBlocs"></span> bloc<span x-show="nombreBlocs > 1">s</span>
                            @isset($payload['max_blocs'])
                                (au plus {{ $payload['max_blocs'] }})
                            @endisset
                        </span>
                    </p>

                    <ol class="flex flex-col items-start gap-1.5" x-on:click.self="cible = null">
                        <li class="programme-debut" aria-hidden="true">⚑ quand je lance</li>
                        <template x-for="(instruction, i) in programme" :key="i">
                            <li class="w-full">
                                <template x-if="instruction.bloc !== 'repeter'">
                                    <span class="bloc" x-bind:class="'bloc--' + @js(collect($noms)->map->famille->all())[instruction.bloc]" x-bind:data-actif="actif === String(i)">
                                        <span aria-hidden="true" x-text="@js(collect($noms)->map->symbole->all())[instruction.bloc]"></span>
                                        <span x-text="@js(collect($noms)->map->libelle->all())[instruction.bloc]"></span>
                                        <button type="button" class="bloc-retirer" x-on:click="retirer(i)" aria-label="Retirer ce bloc">×</button>
                                    </span>
                                </template>
                                <template x-if="instruction.bloc === 'repeter'">
                                    <div class="boucle" x-bind:data-cible="cible === i">
                                        <div class="bloc bloc--boucle">
                                            <span aria-hidden="true">⟳</span>
                                            répéter
                                            <button type="button" class="bloc-compteur" x-on:click="changerFois(i, -1)" aria-label="Une fois de moins">−</button>
                                            <span class="font-chiffres text-lg" x-text="instruction.fois"></span>
                                            <button type="button" class="bloc-compteur" x-on:click="changerFois(i, 1)" aria-label="Une fois de plus">+</button>
                                            fois
                                            <button type="button" class="bloc-retirer" x-on:click="retirer(i)" aria-label="Retirer cette boucle">×</button>
                                        </div>
                                        <ol class="boucle-corps" x-on:click.self="viser(i)">
                                            <template x-for="(sous, j) in instruction.corps" :key="j">
                                                <li>
                                                    <span class="bloc" x-bind:class="'bloc--' + @js(collect($noms)->map->famille->all())[sous.bloc]" x-bind:data-actif="actif === i + '.' + j">
                                                        <span aria-hidden="true" x-text="@js(collect($noms)->map->symbole->all())[sous.bloc]"></span>
                                                        <span x-text="@js(collect($noms)->map->libelle->all())[sous.bloc]"></span>
                                                        <button type="button" class="bloc-retirer" x-on:click="retirer(i, j)" aria-label="Retirer ce bloc">×</button>
                                                    </span>
                                                </li>
                                            </template>
                                            <li>
                                                <button type="button" class="boucle-viser" x-on:click="viser(i)">
                                                    <span x-show="cible === i">Les blocs s’ajoutent ici. Touche pour sortir.</span>
                                                    <span x-show="cible !== i">Touche ici pour ajouter des blocs dans la boucle</span>
                                                </button>
                                            </li>
                                        </ol>
                                    </div>
                                </template>
                            </li>
                        </template>
                        <li x-show="programme.length === 0" class="text-sm text-encre-douce">Touche les blocs ci-dessus pour construire le programme.</li>
                    </ol>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" class="bouton bouton--principal" x-on:click="lancer()" x-bind:disabled="enCours">▶ Lancer</button>
                    <button type="button" class="bouton bouton--calme" x-on:click="reinitialiser()">⟲ Replacer le hamster</button>
                    <button type="button" class="bouton bouton--calme" x-on:click="annuler()" x-bind:disabled="enCours">↶ Annuler</button>
                    <button type="button" class="bouton bouton--calme" x-on:click="toutEffacer()" x-bind:disabled="enCours">Tout effacer</button>
                </div>

                <p class="min-h-6 font-bold" x-text="message" aria-live="polite"></p>
            @else
                <p class="etiquette">
                    @if ($construire)
                        {{ $apercu ? 'Un programme qui marche' : 'Ton programme' }}
                    @else
                        Le programme
                    @endif
                </p>
                <ol class="programme flex flex-col items-start gap-1.5">
                    <li class="programme-debut" aria-hidden="true">⚑ quand je lance</li>
                    @forelse ($programmeAffiche as $instruction)
                        <li>
                            @if ($instruction['bloc'] === 'repeter')
                                <div class="boucle">
                                    <div class="bloc bloc--boucle"><span aria-hidden="true">⟳</span> répéter <span class="font-chiffres text-lg">{{ $instruction['fois'] }}</span> fois</div>
                                    <ol class="boucle-corps">
                                        @foreach ($instruction['corps'] as $sous)
                                            <li><span class="bloc bloc--{{ $famille($sous['bloc']) }}"><span aria-hidden="true">{{ Programme::symbole($sous['bloc']) }}</span> {{ Programme::libelle($sous['bloc']) }}</span></li>
                                        @endforeach
                                    </ol>
                                </div>
                            @else
                                <span class="bloc bloc--{{ $famille($instruction['bloc']) }}"><span aria-hidden="true">{{ Programme::symbole($instruction['bloc']) }}</span> {{ Programme::libelle($instruction['bloc']) }}</span>
                            @endif
                        </li>
                    @empty
                        <li class="text-sm text-encre-douce">Programme vide.</li>
                    @endforelse
                </ol>

                @if ($saisie)
                    <p class="text-sm text-encre-douce">Le hamster part de la case {{ Programme::nomCase([$depart['x'], $depart['y']]) }}. Touche la case où il s’arrête.</p>
                @endif
            @endif
        </div>
    </div>
</div>
