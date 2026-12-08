{{-- Scène de bulles « glouton » : voir <x-scenes.cibles>. --}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => [], 'chrono' => null])

<x-scenes.cibles decor="glouton" :$payload :$modele :$solution :$reponse />
