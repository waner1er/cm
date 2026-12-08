{{--
    Tablette (composant Alpine `tablette`) : toucher les parts d'une figure pour les colorier.
    Rectangle (tablette de chocolat), disque ou barre partagés en parts égales. Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Types\Tablette;

    $total = Tablette::total($payload);
    $saisie = $modele !== null && $solution === null;
    $attendues = $solution ? intdiv($total * $solution['numerateur'], $solution['denominateur']) : null;
    $coloriees = $modele === null && $solution !== null ? range(0, max(0, $attendues - 1)) : Tablette::cases($reponse);
    if ($modele === null && $attendues === 0) {
        $coloriees = [];
    }
    $etat = match (true) {
        $solution === null || $saisie => null,
        $modele === null => 'correction',
        count($coloriees) === $attendues => 'juste',
        default => 'pasencore',
    };

    // Parts : liste de [élément SVG, attributs] dans un repère de 400 de large.
    $parts = [];
    if ($payload['forme'] === 'rectangle') {
        $cote = min(60, intdiv(400, $payload['colonnes']));
        for ($i = 0; $i < $total; $i++) {
            $x = ($i % $payload['colonnes']) * $cote;
            $y = intdiv($i, $payload['colonnes']) * $cote;
            $parts[] = ['rect', "x=\"".($x + 2)."\" y=\"".($y + 2)."\" width=\"".($cote - 4)."\" height=\"".($cote - 4)."\" rx=\"4\""];
        }
        $largeur = $payload['colonnes'] * $cote;
        $hauteur = $payload['lignes'] * $cote;
    } elseif ($payload['forme'] === 'barre') {
        $cote = intdiv(400, $total);
        for ($i = 0; $i < $total; $i++) {
            $parts[] = ['rect', "x=\"".($i * $cote)."\" y=\"0\" width=\"{$cote}\" height=\"70\""];
        }
        $largeur = $total * $cote;
        $hauteur = 70;
    } else {
        $r = 120;
        for ($i = 0; $i < $total; $i++) {
            $a1 = deg2rad(-90 + 360 * $i / $total);
            $a2 = deg2rad(-90 + 360 * ($i + 1) / $total);
            $d = sprintf('M %d %d L %.2f %.2f A %d %d 0 0 1 %.2f %.2f Z', $r, $r, $r + $r * cos($a1), $r + $r * sin($a1), $r, $r, $r + $r * cos($a2), $r + $r * sin($a2));
            $parts[] = ['path', "d=\"{$d}\""];
        }
        $largeur = $hauteur = 2 * $r;
    }
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>

    <div
        wire:key="tablette-{{ $saisie ? 'saisie' : 'corrige' }}"
        @if ($saisie) wire:ignore x-data="tablette({ modele: @js($modele) })" @endif
        class="flex flex-col items-center gap-3"
        @if ($etat) data-etat="{{ $etat }}" @endif
    >
        <svg viewBox="-4 -4 {{ $largeur + 8 }} {{ $hauteur + 8 }}" class="tablette tablette--{{ $payload['forme'] }} w-full" style="max-width: {{ $payload['forme'] === 'disque' ? 18 : 28 }}rem" role="group" aria-label="Figure partagée en {{ $total }} parts égales">
            @foreach ($parts as $i => [$element, $attributs])
                @if ($saisie)
                    <{{ $element }} {!! $attributs !!} class="tablette-part" role="button" tabindex="0" aria-label="Part {{ $i + 1 }}"
                        x-on:click="basculer({{ $i }})" x-on:keydown.enter.prevent="basculer({{ $i }})"
                        x-bind:data-coloriee="cases.includes({{ $i }})" x-bind:aria-pressed="cases.includes({{ $i }})" />
                @else
                    <{{ $element }} {!! $attributs !!} class="tablette-part" @if (in_array($i, $coloriees, true)) data-coloriee="true" @endif />
                @endif
            @endforeach
        </svg>

        @if ($saisie)
            <p class="text-sm text-encre-douce"><span x-text="cases.length"></span> part(s) coloriée(s) sur {{ $total }}. Touche une part pour la colorier ou l’effacer.</p>
        @elseif ($etat === 'pasencore')
            <p>Il fallait colorier <span class="surligne font-bold">{{ $attendues }} parts sur {{ $total }}</span>.</p>
        @endif
    </div>
</div>
