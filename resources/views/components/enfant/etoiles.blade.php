{{-- Étoiles gagnées à un jeu (0 à 3). --}}
@props(['nombre' => 0, 'grandes' => false])

<span {{ $attributes->class(['etoiles', 'etoiles--grandes' => $grandes]) }} role="img" aria-label="{{ $nombre }} étoile{{ $nombre > 1 ? 's' : '' }} sur 3">
    @foreach (range(1, 3) as $rang)
        <span class="etoile" @if ($rang <= $nombre) data-allumee @endif aria-hidden="true">★</span>
    @endforeach
</span>
