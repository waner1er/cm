{{-- Scène de QCM « fusee » : voir <x-scenes.choix>. --}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => [], 'chrono' => null])

<x-scenes.choix decor="fusee" :$payload :$modele :$solution :$reponse />
