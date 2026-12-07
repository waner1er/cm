{{--
    Tracés de géométrie dessinés côté serveur (figure donnée, exemple de l'aperçu, réponse corrigée),
    à placer dans le <svg> de <x-exercices.geometrie-guidee>. Mêmes dessins que `resources/js/geometrie.js`.
--}}
@props(['objets', 'couleur' => '#0369a1', 'epaisseur' => 3])

@php
    $taille = \App\Exercises\Types\GeometrieGuidee::TAILLE;
    $marge = \App\Exercises\Types\GeometrieGuidee::MARGE;
    $px = fn (float $valeur): float => $marge + $valeur * $taille;
    $prolonger = function (array $a, array $b): array {
        $longueur = \App\Exercises\Geometrie::distance($a, $b) ?: 1.0;
        $u = [($b[0] - $a[0]) / $longueur, ($b[1] - $a[1]) / $longueur];

        return [[$a[0] - $u[0] * 100, $a[1] - $u[1] * 100], [$a[0] + $u[0] * 100, $a[1] + $u[1] * 100]];
    };
@endphp

<g stroke="{{ $couleur }}" stroke-width="{{ $epaisseur }}" stroke-linecap="round" fill="none">
    @foreach (\App\Exercises\Types\GeometrieGuidee::objetsValides($objets) as $objet)
        @if ($objet['type'] === 'point')
            <circle cx="{{ $px($objet['x']) }}" cy="{{ $px($objet['y']) }}" r="5" fill="{{ $couleur }}" stroke="none" />
            @if (! empty($objet['nom']))
                <text x="{{ $px($objet['x']) + 8 }}" y="{{ $px($objet['y']) - 8 }}" fill="{{ $couleur }}" stroke="none" font-size="18" font-weight="700">{{ $objet['nom'] }}</text>
            @endif
        @elseif ($objet['type'] === 'cercle')
            <circle cx="{{ $px($objet['centre'][0]) }}" cy="{{ $px($objet['centre'][1]) }}" r="{{ \App\Exercises\Geometrie::distance($objet['centre'], $objet['point']) * $taille }}" />
            <circle cx="{{ $px($objet['centre'][0]) }}" cy="{{ $px($objet['centre'][1]) }}" r="3" fill="{{ $couleur }}" stroke="none" />
        @else
            @php
                [$debut, $fin] = $objet['type'] === 'droite' ? $prolonger($objet['a'], $objet['b']) : [$objet['a'], $objet['b']];
            @endphp
            <line x1="{{ $px($debut[0]) }}" y1="{{ $px($debut[1]) }}" x2="{{ $px($fin[0]) }}" y2="{{ $px($fin[1]) }}" />
            <circle cx="{{ $px($objet['a'][0]) }}" cy="{{ $px($objet['a'][1]) }}" r="4" fill="{{ $couleur }}" stroke="none" />
            <circle cx="{{ $px($objet['b'][0]) }}" cy="{{ $px($objet['b'][1]) }}" r="4" fill="{{ $couleur }}" stroke="none" />
        @endif
    @endforeach
</g>
