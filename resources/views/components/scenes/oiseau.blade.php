{{-- Scène de QCM « oiseau » : voir <x-scenes.choix>. --}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => [], 'chrono' => null])

<x-scenes.choix decor="oiseau" :$payload :$modele :$solution :$reponse />
