{{--
    Opération posée en colonnes. L'enfant remplit le résultat case par case (de droite à gauche : le curseur
    passe tout seul à la case de gauche), les produits partiels d'une multiplication à plusieurs chiffres,
    et la virgule si `virgule_a_placer`. La ligne des retenues est un brouillon, jamais corrigé.
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    $disposition = \App\Exercises\Types\CalculPose::disposition($payload);
    $largeur = $disposition['largeur'];
    $saisie = $modele !== null && $solution === null;
    $corrige = $modele !== null && $solution !== null;
    $apercu = $modele === null;
    $virguleAPlacer = ! empty($payload['virgule_a_placer']);
    $virguleDonnee = isset($reponse['virgule']) ? (int) $reponse['virgule'] : null;
    $avecRetenues = $saisie && $payload['operation'] !== 'soustraction';
    $grille = 'grid-template-columns: repeat('.($largeur + 1).', minmax(0, 3.75rem))';
    $classesCase = 'relative flex h-[4.5rem] items-center justify-center font-chiffres text-4xl';

    // Cases à corriger d'une ligne de produit partiel : les zéros de décalage sont écrits d'avance.
    $decales = fn (array $produit): array => array_map(
        fn (int $colonne): bool => $colonne >= $largeur - $produit['decalage'],
        array_keys($produit['cases']),
    );
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] ?? 'Pose et calcule.' }}</p>

    <div
        x-data="calculPose({ modele: @js($modele), virgule: @js($virguleDonnee) })"
        class="max-w-full self-start overflow-x-auto rounded-cadre bg-surface-2 p-3 sm:p-5"
    >
        @if ($avecRetenues)
            <div class="grid" style="{{ $grille }}" aria-label="Retenues (brouillon)">
                <span></span>
                @for ($colonne = 0; $colonne < $largeur; $colonne++)
                    <div class="flex h-10 items-end justify-center">
                        <input type="text" maxlength="1" inputmode="numeric" aria-label="Retenue colonne {{ $colonne + 1 }}" class="case case--retenue w-8! border-dashed bg-transparent">
                    </div>
                @endfor
            </div>
        @endif

        @foreach ($disposition['operandes'] as $rang => $operande)
            <div class="grid" style="{{ $grille }}">
                <div class="{{ $classesCase }} text-accent">{{ $rang === 1 ? $disposition['signe'] : '' }}</div>
                @foreach ($operande['cases'] as $colonne => $chiffre)
                    <div class="{{ $classesCase }}">
                        {{ $chiffre }}
                        @if ($operande['virgule'] === $colonne)
                            <span class="absolute -right-1 bottom-1 text-2xl">,</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach

        @foreach ([...$disposition['produits'], 'resultat'] as $ligne => $produit)
            @php
                $estResultat = $produit === 'resultat';
                $attendues = $estResultat ? $disposition['resultat']['cases'] : $produit['cases'];
                $fixes = $estResultat ? array_fill(0, $largeur, false) : $decales($produit);
                $donnees = $estResultat ? ($reponse['resultat'] ?? []) : ($reponse['produits'][$ligne] ?? []);
                $chemin = $estResultat ? "{$modele}.resultat" : "{$modele}.produits.{$ligne}";
                $traitAuDessus = $loop->first || $estResultat;
            @endphp

            <div data-ligne @class(['grid', 'mt-1 border-t-[3px] border-encre pt-1' => $traitAuDessus]) style="{{ $grille }}">
                <span></span>
                @foreach ($attendues as $colonne => $attendue)
                    @php
                        $donnee = trim((string) ($donnees[$colonne] ?? ''));
                        $juste = $corrige ? $donnee === (string) $attendue : null;
                        $etat = match (true) {
                            $juste === null || ($attendue === null && $donnee === '') => null,
                            $juste => 'juste',
                            default => 'pasencore',
                        };
                    @endphp
                    <div class="{{ $classesCase }}">
                        @if ($fixes[$colonne])
                            <span class="text-encre-douce">0</span>
                        @elseif ($apercu)
                            @if ($attendue !== null)<span class="case inline-flex items-center justify-center" data-etat="correction">{{ $attendue }}</span>@endif
                        @else
                            <input
                                data-case
                                type="text"
                                maxlength="1"
                                inputmode="numeric"
                                autocomplete="off"
                                aria-label="{{ $estResultat ? 'Résultat' : 'Ligne '.($ligne + 1) }}, colonne {{ $colonne + 1 }}"
                                x-on:input="suivante($event)"
                                wire:model="{{ $chemin }}.{{ $colonne }}"
                                @disabled($corrige)
                                class="case"
                                @if ($etat) data-etat="{{ $etat }}" @endif
                            >
                        @endif

                        @if ($estResultat && ! $virguleAPlacer && $disposition['resultat']['virgule'] === $colonne)
                            <span class="absolute -right-1 bottom-1 text-2xl">,</span>
                        @elseif ($estResultat && $virguleAPlacer && $colonne < $largeur - 1)
                            @if ($saisie)
                                <button
                                    type="button"
                                    x-on:click="placerVirgule({{ $colonne }})"
                                    :class="virgule === {{ $colonne }} ? 'text-encre' : 'text-encre-douce/40 hover:text-accent'"
                                    class="absolute -right-2.5 bottom-0 z-10 h-8 w-5 text-4xl leading-none"
                                    aria-label="Placer la virgule après la colonne {{ $colonne + 1 }}"
                                >,</button>
                            @elseif (($apercu ? $disposition['resultat']['virgule'] : $virguleDonnee) === $colonne)
                                <span @class([
                                    'absolute -right-1 bottom-1 text-2xl',
                                    'text-encre-douce line-through' => $corrige && $virguleDonnee !== $disposition['resultat']['virgule'],
                                ])>,</span>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach

        @if ($corrige)
            @php
                $toutJuste = collect($disposition['resultat']['cases'])->every(
                    fn (?string $attendue, int $colonne): bool => trim((string) ($reponse['resultat'][$colonne] ?? '')) === (string) $attendue,
                );
            @endphp
            @unless ($toutJuste)
                <div class="mt-2 grid" style="{{ $grille }}" aria-label="Résultat attendu">
                    <span class="flex items-center text-sm font-bold">Réponse</span>
                    @foreach ($disposition['resultat']['cases'] as $colonne => $attendue)
                        <div class="{{ $classesCase }}">
                            @if ($attendue !== null)<span class="case inline-flex items-center justify-center" data-etat="correction">{{ $attendue }}</span>@endif
                            @if ($disposition['resultat']['virgule'] === $colonne)
                                <span class="absolute -right-1 bottom-1 text-2xl">,</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endunless
        @endif
    </div>

    @if ($virguleAPlacer && $saisie)
        <p class="text-sm text-encre-douce">Touche l'espace entre deux cases du résultat pour placer la virgule.</p>
    @endif
</div>
