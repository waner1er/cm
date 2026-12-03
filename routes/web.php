<?php

use Illuminate\Support\Facades\Route;

// Espace enfant : choix du profil puis PIN.
Route::livewire('/', 'pages::profils')->name('enfant.profils');

Route::middleware('enfant')->group(function () {
    Route::livewire('/accueil', 'pages::accueil')->name('enfant.accueil');
    Route::livewire('/matieres/{subject}', 'pages::matiere')->name('enfant.matiere');
});
