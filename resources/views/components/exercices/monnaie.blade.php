{{--
    Monnaie (composant Alpine `monnaie`) : la caisse contient une pièce ou un billet de chaque valeur proposée ;
    toucher une valeur la pose sur le comptoir, toucher le comptoir la reprend. Le total n'est pas affiché :
    c'est à l'enfant de compter. Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Types\Monnaie;

    $valeurs = $payload['pieces'];
    rsort($valeurs);
    $saisie = $modele !== null && $solution === null;
    $nom = fn (int $valeur): string => $valeur >= 100 ? intdiv($valeur, 100).' €' : $valeur.' c';
    $sorte = fn (int $valeur): string => match (true) {
        $valeur >= 500 => 'billet billet--'.$valeur,
        $valeur >= 100 => 'piece piece--euro',
        $valeur >= 10 => 'piece piece--or',
        default => 'piece piece--cuivre',
    };
    $posees = $modele === null && $solution !== null
        ? (function () use ($solution, $valeurs): array {
            $reste = (int) $solution['montant'];
            $pieces = [];
            foreach ($valeurs as $valeur) {
                while ($reste >= $valeur) {
                    $pieces[] = $valeur;
                    $reste -= $valeur;
                }
            }
            return $pieces;
        })()
        : array_map(intval(...), (array) ($reponse['pieces'] ?? []));
    rsort($posees);
    $classes = collect($valeurs)->mapWithKeys(fn (int $valeur): array => [$valeur => $sorte($valeur)])->all();
    $noms = collect($valeurs)->mapWithKeys(fn (int $valeur): array => [$valeur => $nom($valeur)])->all();
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    <div class="ticket">
        <p>Prix : <strong class="font-chiffres">{{ Monnaie::ecrire($payload['prix']) }}</strong></p>
        @if ($payload['mode'] === 'rendre')
            <p>Le client donne : <strong class="font-chiffres">{{ Monnaie::ecrire($payload['donne']) }}</strong></p>
            <p class="text-sm text-encre-douce">Pose sur le comptoir la monnaie à lui rendre.</p>
        @else
            <p class="text-sm text-encre-douce">Pose sur le comptoir de quoi payer le prix exact.</p>
        @endif
        @isset($payload['max_pieces'])
            <p class="text-sm font-bold">Au plus {{ $payload['max_pieces'] }} pièces et billets.</p>
        @endisset
    </div>

    @if ($saisie)
        <div wire:ignore wire:key="monnaie-saisie" x-data="monnaie({ modele: @js($modele) })" class="flex flex-col gap-4">
            <div class="flex flex-col gap-2">
                <p class="etiquette">La caisse</p>
                <div class="caisse" role="group" aria-label="Pièces et billets">
                    @foreach ($valeurs as $valeur)
                        <button type="button" class="{{ $sorte($valeur) }}" x-on:click="poser({{ $valeur }})" aria-label="Poser {{ $nom($valeur) }}">{{ $nom($valeur) }}</button>
                    @endforeach
                </div>
            </div>
            <div class="flex flex-col gap-2">
                <p class="etiquette flex justify-between gap-2">
                    <span>Le comptoir</span>
                    <span><span x-text="comptoir.length"></span> pièce(s) et billet(s)</span>
                </p>
                <div class="comptoir" aria-live="polite">
                    <template x-for="piece in trie" :key="piece.i">
                        <button
                            type="button"
                            x-bind:class="@js($classes)[piece.valeur]"
                            x-on:click="reprendre(piece.i)"
                            x-text="@js($noms)[piece.valeur]"
                            aria-label="Reprendre"
                        ></button>
                    </template>
                    <p x-show="comptoir.length === 0" class="text-sm text-encre-douce">Touche les pièces et les billets de la caisse.</p>
                </div>
            </div>
        </div>
    @else
        <div wire:key="monnaie-corrige" class="flex flex-col gap-2">
            <p class="etiquette">{{ $modele === null ? 'Une bonne façon de faire' : 'Ton comptoir' }}</p>
            <div class="comptoir" @if ($solution) data-etat="{{ $modele === null ? 'correction' : (array_sum($posees) === (int) $solution['montant'] ? 'juste' : 'pasencore') }}" @endif>
                @forelse ($posees as $valeur)
                    <span class="{{ $sorte($valeur) }}">{{ $nom($valeur) }}</span>
                @empty
                    <span class="text-sm">Rien.</span>
                @endforelse
            </div>
            @if ($solution && $modele !== null)
                <p>Total posé : <strong class="font-chiffres">{{ Monnaie::ecrire(array_sum($posees)) }}</strong> — il fallait <strong class="font-chiffres">{{ Monnaie::ecrire((int) $solution['montant']) }}</strong>.</p>
            @endif
        </div>
    @endif
</div>
