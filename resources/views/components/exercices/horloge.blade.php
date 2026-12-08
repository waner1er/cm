{{--
    Horloge (composant Alpine `horloge`). `lire` / `calculer` : le cadran montre une heure (ou l'heure de départ),
    l'enfant règle l'affichage en chiffres. `regler` : l'enfant règle les aiguilles d'un cadran.
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Types\Horloge;

    $mode = $payload['mode'];
    $pas = (int) $payload['pas'];
    $saisie = $modele !== null && $solution === null;
    $donnee = isset($payload['heure']) ? Horloge::minutes($payload['heure']) : null;
    $repondue = $modele === null ? ($solution['heure'] ?? null) : ($reponse['heure'] ?? null);
    $etat = match (true) {
        $solution === null => null,
        $modele === null => 'correction',
        $repondue !== null && (Horloge::minutes($repondue) - Horloge::minutes($solution['heure'])) % 720 === 0 => 'juste',
        default => 'pasencore',
    };
    $boutons = [[-60, '− 1 h'], [60, '+ 1 h'], [-$pas, '− '.$pas.' min'], [$pas, '+ '.$pas.' min']];
    if ($pas === 1) {
        $boutons[] = [-10, '− 10 min'];
        $boutons[] = [10, '+ 10 min'];
    }
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    <div class="flex flex-wrap items-center justify-center gap-6">
        @if ($donnee !== null)
            <div class="flex flex-col items-center gap-2">
                <x-enfant.cadran :minutes="$donnee" class="w-44 sm:w-52" libelle="Horloge de la question" />
                @if ($mode === 'calculer')
                    <p class="ticket text-center">Durée : <strong class="font-chiffres">{{ intdiv($payload['duree'], 60) > 0 ? intdiv($payload['duree'], 60).' h ' : '' }}{{ $payload['duree'] % 60 > 0 ? ($payload['duree'] % 60).' min' : '' }}</strong></p>
                @endif
            </div>
        @endif

        @if ($saisie)
            <div wire:ignore wire:key="horloge-saisie" x-data="horloge({ modele: @js($modele), pas: {{ $pas }} })" class="flex flex-col items-center gap-3">
                @if ($mode === 'regler')
                    <x-enfant.cadran anime class="w-52 sm:w-60" libelle="Horloge à régler" />
                @else
                    <p class="afficheur" aria-live="polite"><span x-text="texte.slice(0, 2)"></span><span class="afficheur-deux-points">:</span><span x-text="texte.slice(3)"></span></p>
                @endif
                <div class="grid grid-cols-2 gap-2">
                    @foreach ($boutons as [$ecart, $libelle])
                        <button type="button" class="bouton bouton--calme min-h-11!" x-on:click="changer({{ $ecart }})">{{ $libelle }}</button>
                    @endforeach
                </div>
            </div>
        @else
            <div wire:key="horloge-corrige" class="flex flex-col items-center gap-2" @if ($etat) data-etat="{{ $etat }}" @endif>
                @if ($mode === 'regler')
                    <x-enfant.cadran :minutes="$repondue ? Horloge::minutes($repondue) : 0" class="w-52" libelle="Horloge réglée" />
                @else
                    <p class="afficheur">{{ $repondue ?? '--:--' }}</p>
                @endif
                @if ($etat === 'pasencore')
                    <p>Il fallait <span class="surligne font-bold">{{ Horloge::ecrire($solution['heure']) }}</span>.</p>
                @endif
            </div>
        @endif
    </div>
</div>
