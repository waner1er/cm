<?php

use App\Http\Controllers\ImageDessinController;
use Illuminate\Support\Facades\Route;

// Espace enfant : choix du profil puis PIN.
Route::livewire('/', 'pages::profils')->name('enfant.profils');

Route::middleware('enfant')->group(function () {
    Route::livewire('/accueil', 'pages::accueil')->name('enfant.accueil');
    Route::livewire('/matieres/{subject}', 'pages::matiere')->name('enfant.matiere');
    Route::livewire('/seances/{practiceSession}', 'pages::seance')->name('enfant.seance');
    Route::livewire('/seances/{practiceSession}/bilan', 'pages::bilan')->name('enfant.bilan');
    Route::livewire('/progression', 'pages::progression')->name('enfant.progression');
    Route::livewire('/jeux', 'pages::jeux')->name('enfant.jeux');
    Route::livewire('/dessins', 'pages::dessins')->name('enfant.dessins');
    Route::livewire('/univers', 'pages::univers')->name('enfant.univers');
});

// Image d'un dessin libre : l'enfant qui l'a dessiné ou son parent (vérifié dans le contrôleur).
Route::get('/dessins/{drawing}/image', ImageDessinController::class)->name('dessins.image');
