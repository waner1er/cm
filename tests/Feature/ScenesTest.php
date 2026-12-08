<?php

use App\Jeux\Jeu;
use App\Jeux\Scenes;
use App\Models\Exercise;

it('donne une scène aux exercices dont les textes tiennent sur les cibles', function () {
    $qcm = Exercise::factory()->make(['id' => 7]);
    $long = Exercise::factory()->make(['payload' => ['question' => 'Laquelle ?', 'choix' => ['une très longue réponse qui ne tient pas', 'b', 'c']]]);
    $nombre = Exercise::factory()->saisieCourte('1 250')->make(['payload' => ['question' => 'Combien font 25 × 50 ?']]);
    $mot = Exercise::factory()->saisieCourte('chevaux')->make(['payload' => ['question' => 'Le pluriel de cheval ?']]);

    expect(Scenes::pour($qcm))->toBeIn(Scenes::PAR_TYPE['qcm'])
        ->and(Scenes::pour($qcm, graine: 3))->toBe(Scenes::pour($qcm, graine: 3))
        ->and(Scenes::pour($long))->toBeNull()
        ->and(Scenes::pour($nombre))->toBe('meteores')
        ->and(Scenes::pour($mot))->toBeNull()
        ->and(Scenes::pour(Exercise::factory()->vraiFaux()->make()))->toBe('paniers');
});

it('prend la scène imposée par le jeu quand elle va au type', function () {
    $jeu = new Jeu('essai', 'Essai', 'Essai.', 'mathematiques', scene: 'bateau');

    expect(Scenes::pour(Exercise::factory()->make(['id' => 1]), $jeu))->toBe('bateau')
        ->and(Scenes::pour(Exercise::factory()->vraiFaux()->make(), $jeu))->toBeNull();
});

it('garde la réponse du type sous la scène, et marque la correction', function (string $scene, array $payload, array $solution, array $reponse, string $champ) {
    $this->blade("<x-scenes.{$scene} :payload=\"\$payload\" modele=\"reponse\" />", ['payload' => $payload])
        ->assertSee($champ, false)
        ->assertSee('scene-plateau', false);

    $this->blade("<x-scenes.{$scene} :payload=\"\$payload\" modele=\"reponse\" :solution=\"\$solution\" :reponse=\"\$reponse\" />", compact('payload', 'solution', 'reponse'))
        ->assertSee('data-etat="juste"', false);
})->with([
    'fusée' => ['fusee', ['question' => '6 × 7 = ?', 'choix' => ['42', '48', '36']], ['index' => 0], ['index' => 0], 'wire:model="reponse.index"'],
    'voilier' => ['bateau', ['question' => '63 + ? = 100', 'choix' => ['47', '37']], ['index' => 1], ['index' => 1], 'wire:model="reponse.index"'],
    'oiseau' => ['oiseau', ['question' => '3 × 4 = ?', 'choix' => ['12', '7', '34', '15']], ['index' => 0], ['index' => 0], 'wire:model="reponse.index"'],
    'paniers' => ['paniers', ['affirmation' => '72 est le double de 36.'], ['valeur' => true], ['valeur' => true], 'wire:model="reponse.valeur"'],
    'tir' => ['tir', ['consigne' => 'Vise les multiples de 5.', 'bulles' => ['10', '12', '25']], ['bonnes' => [0, 2]], ['choisies' => [0, 2]], 'reponse.choisies'],
    'grenouille' => ['glouton', ['consigne' => 'Gobe les nombres pairs.', 'bulles' => ['4', '7', '8']], ['bonnes' => [0, 2]], ['choisies' => [0, 2]], 'reponse.choisies'],
    'météores' => ['meteores', ['question' => 'Combien font 6 × 7 ?'], ['reponses' => ['42']], ['texte' => '42'], 'wire:model="reponse.texte"'],
]);
