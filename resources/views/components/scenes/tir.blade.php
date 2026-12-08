{{-- Scène de bulles « tir » : voir <x-scenes.cibles>. --}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => [], 'chrono' => null])

<x-scenes.cibles decor="tir" :$payload :$modele :$solution :$reponse />
