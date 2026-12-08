{{--
    Haut des écrans de l'espace enfant : navigation principale (vocabulaire de l'univers) et profil.
    `actif` : accueil | jeux | progression | dessins | univers.
--}}
@props(['actif' => null])

@php
    $enfant = \App\Support\SessionEnfant::enfant(request());
    $univers = \App\Support\Univers::pour($enfant);
    $liens = [
        'accueil' => [route('enfant.accueil'), $univers->mot('accueil')],
        'jeux' => [route('enfant.jeux'), 'Jeux'],
        'progression' => [route('enfant.progression'), 'Ma progression'],
        'dessins' => [route('enfant.dessins'), 'Mes dessins'],
        'univers' => [route('enfant.univers'), 'Mon univers'],
    ];
@endphp

<header {{ $attributes->class('flex flex-wrap items-center justify-between gap-4') }}>
    <nav class="nav" aria-label="Navigation principale">
        @foreach ($liens as $cle => [$url, $libelle])
            <a class="nav-lien" href="{{ $url }}" wire:navigate @if ($actif === $cle) aria-current="page" @endif>{{ $libelle }}</a>
        @endforeach
    </nav>

    @if ($enfant)
        <span class="flex items-center gap-3 font-bold">
            <span class="avatar-matiere" @if ($enfant->codeAvatar()) data-matiere="{{ $enfant->codeAvatar() }}" @endif aria-hidden="true">{{ $enfant->initiale() }}</span>
            {{ $enfant->prenom }}
        </span>
    @endif
</header>
