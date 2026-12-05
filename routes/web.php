<?php

use Illuminate\Support\Facades\Route;

// Espace enfant : choix du profil puis PIN.
Route::livewire('/', 'pages::profils')->name('enfant.profils');

Route::middleware('enfant')->group(function () {
    Route::livewire('/accueil', 'pages::accueil')->name('enfant.accueil');
    Route::livewire('/matieres/{subject}', 'pages::matiere')->name('enfant.matiere');
    Route::livewire('/seances/{practiceSession}', 'pages::seance')->name('enfant.seance');
    Route::livewire('/seances/{practiceSession}/bilan', 'pages::bilan')->name('enfant.bilan');
    Route::livewire('/progression', 'pages::progression')->name('enfant.progression');
});
