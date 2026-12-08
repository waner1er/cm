{{--
    Carte d'un jeu du catalogue : consigne, chrono éventuel et un bouton par niveau (étoiles, record, niveau fermé).
    Les boutons appellent `jouer(slug, niveau)` sur la page Livewire qui affiche la carte.
--}}
@props(['jeu', 'palmares'])

@php
    /** @var \App\Jeux\Jeu $jeu */
    /** @var \App\Jeux\Palmares $palmares */
@endphp

<article {{ $attributes->class('cadre carte-jeu') }}>
    <h3 class="carte-jeu-titre">{{ $jeu->titre }}</h3>
    <p class="carte-jeu-consigne">{{ $jeu->consigne }}</p>
    <p class="etiquette">
        {{ $jeu->manches }} manches{{ $jeu->aUnChrono() ? ' · chrono' : '' }}
    </p>

    <div class="carte-jeu-niveaux">
        @foreach (range(1, \App\Jeux\Catalogue::NIVEAUX) as $niveau)
            @php
                $ouvert = $palmares->niveauOuvert($jeu->slug, $niveau);
                $meilleur = $palmares->meilleur($jeu->slug, $niveau);
                $aReussir = (int) ceil($jeu->manches * \App\Jeux\Palmares::SEUIL_NIVEAU_SUIVANT);
            @endphp
            <button
                type="button"
                wire:key="jeu-{{ $jeu->slug }}-{{ $niveau }}"
                wire:click="jouer('{{ $jeu->slug }}', {{ $niveau }})"
                @class(['bouton niveau', 'bouton--principal' => $ouvert && $meilleur === null])
                @disabled(! $ouvert)
                @if (! $ouvert) title="Réussis {{ $aReussir }} manches sur {{ $jeu->manches }} au niveau {{ $niveau - 1 }} pour l’ouvrir" @endif
            >
                <span>Niveau {{ $niveau }}</span>
                @if ($meilleur)
                    <x-enfant.etoiles :nombre="$palmares->etoiles($jeu->slug, $niveau)" />
                    <span class="text-xs">Record {{ $meilleur['justes'] }}/{{ $meilleur['manches'] }}</span>
                @elseif (! $ouvert)
                    <span class="text-xs">{{ $aReussir }}/{{ $jeu->manches }} au niveau {{ $niveau - 1 }}</span>
                @endif
            </button>
        @endforeach
    </div>
</article>
