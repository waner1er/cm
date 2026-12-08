{{--
    Décor d'une scène de jeu (dessins originaux, purement décoratifs). Le décor s'étire sur tout le plateau ;
    les animations (étoiles, vagues, nuages, herbe) s'arrêtent si l'enfant réduit les animations.
--}}
@props(['decor'])

<svg class="scene-fond" viewBox="0 0 160 90" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
    @switch($decor)
        @case('fusee')
        @case('tir')
        @case('meteores')
            <defs>
                <linearGradient id="scene-nuit" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#141c3d" />
                    <stop offset="1" stop-color="#2c3e74" />
                </linearGradient>
            </defs>
            <rect width="160" height="90" fill="url(#scene-nuit)" />
            @foreach ([[12, 10], [30, 24], [52, 8], [70, 30], [96, 12], [118, 26], [140, 8], [150, 40], [24, 50], [84, 46], [132, 56], [8, 70], [60, 62], [108, 70]] as $rang => [$x, $y])
                <circle class="scene-etoile" style="--rang: {{ $rang }}" cx="{{ $x }}" cy="{{ $y }}" r="{{ $rang % 3 === 0 ? 0.9 : 0.6 }}" fill="#fff8dc" />
            @endforeach
            @if ($decor === 'fusee')
                <circle cx="146" cy="14" r="9" fill="#f6e7b0" />
                <circle cx="142" cy="12" r="2" fill="#e6d38f" /><circle cx="149" cy="18" r="1.4" fill="#e6d38f" />
            @else
                <path d="M0 82c20-4 40-4 60 0s40 4 60 0 30-4 40-2v10H0z" fill="#3d4a6b" />
                <path d="M0 86c25-3 50-3 80 0s55 3 80 0v4H0z" fill="#2b3552" />
            @endif
            @break

        @case('bateau')
            <rect width="160" height="90" fill="#bfe6f7" />
            <circle cx="136" cy="16" r="9" fill="#f6c945" />
            <path d="M20 18c2-5 10-5 12 0 4-1 7 2 6 5H16c-2-3 0-6 4-5z" fill="#fff" class="scene-nuage-fond" />
            <path d="M84 12c2-4 8-4 10 0 3-1 6 2 5 4H80c-2-2 0-5 4-4z" fill="#fff" class="scene-nuage-fond" style="--rang: 2" />
            <rect y="46" width="160" height="44" fill="#3b7fc4" />
            <g class="scene-vagues">
                <path d="M-40 48c10-3 10 3 20 0s10-3 20 0 10 3 20 0 10-3 20 0 10 3 20 0 10-3 20 0 10 3 20 0 10-3 20 0 10 3 20 0 10-3 20 0v4h-200z" fill="#5fa3df" />
                <path d="M-40 66c10-3 10 3 20 0s10-3 20 0 10 3 20 0 10-3 20 0 10 3 20 0 10-3 20 0 10 3 20 0 10-3 20 0 10 3 20 0 10-3 20 0" fill="none" stroke="#a9d3f3" stroke-width="0.8" />
                <path d="M-30 80c10-3 10 3 20 0s10-3 20 0 10 3 20 0 10-3 20 0 10 3 20 0 10-3 20 0 10 3 20 0 10-3 20 0 10 3 20 0 10-3 20 0" fill="none" stroke="#a9d3f3" stroke-width="0.8" />
            </g>
            <path d="M0 44l14-6 10 6z" fill="#7aa05a" /><path d="M136 46l10-8 14 8z" fill="#7aa05a" />
            @break

        @case('oiseau')
            <defs>
                <linearGradient id="scene-ciel" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#8fd0f0" />
                    <stop offset="1" stop-color="#e7f6fd" />
                </linearGradient>
            </defs>
            <rect width="160" height="90" fill="url(#scene-ciel)" />
            <circle cx="20" cy="14" r="8" fill="#f6c945" />
            <path d="M0 84c20-10 40-10 60-2 18-8 40-10 56-2 16-6 30-6 44 0v10H0z" fill="#7cc06b" />
            <path d="M0 88c30-6 60-6 90-2 24-4 50-4 70 0v4H0z" fill="#4f9a3a" />
            <path d="M120 78v-10M118 70l2-6 2 6" stroke="#5b3a1d" stroke-width="1.2" fill="none" />
            <circle cx="120" cy="64" r="5" fill="#4f9a3a" />
            @break

        @case('paniers')
            <rect width="160" height="90" fill="#f4e3c3" />
            <rect y="62" width="160" height="28" fill="#d9a066" />
            <path d="M0 62h160M0 72h160M0 82h160M30 62l-10 28M80 62v28M130 62l10 28" stroke="#c28a52" stroke-width="0.6" />
            <path d="M80 62a26 10 0 0 1 0 20" fill="none" stroke="#fff" stroke-width="0.8" opacity=".7" />
            @break

        @case('glouton')
            <rect width="160" height="90" fill="#cdeccf" />
            <circle cx="140" cy="12" r="8" fill="#f6c945" />
            <rect y="62" width="160" height="28" fill="#3b7fc4" />
            <path d="M0 62c20-2 40 2 60 0s40-2 60 0 30 2 40 0" fill="none" stroke="#a9d3f3" stroke-width="0.8" />
            <ellipse cx="80" cy="76" rx="22" ry="6" fill="#4f9a3a" />
            <path d="M80 76l14-5" stroke="#2f6a26" stroke-width="0.8" />
            @foreach ([6, 14, 22, 132, 140, 150] as $rang => $x)
                <path class="scene-herbe" style="--rang: {{ $rang }}" d="M{{ $x }} 62c-1-10 1-18 3-24M{{ $x + 3 }} 62c0-8 2-14 5-18" stroke="#4f9a3a" stroke-width="1.4" fill="none" />
            @endforeach
            <ellipse cx="11" cy="38" rx="1.6" ry="4" fill="#7a4e2d" /><ellipse cx="146" cy="44" rx="1.6" ry="4" fill="#7a4e2d" />
            @break
    @endswitch
</svg>
