{{-- Scène de QCM « bateau » : voir <x-scenes.choix>. --}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => [], 'chrono' => null])

<x-scenes.choix decor="bateau" :$payload :$modele :$solution :$reponse />
