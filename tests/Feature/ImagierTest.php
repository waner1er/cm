<?php

use App\Support\Imagier;

it('reconnaît un mot avec ou sans article, en français comme en anglais', function (string $texte, ?string $dessin) {
    expect(Imagier::pour($texte))->toBe($dessin);
})->with([
    ['chat', 'chat'],
    ['le chat', 'chat'],
    ['Les chats.', 'chat'],
    ['a cat', 'chat'],
    ["l'oiseau", 'oiseau'],
    ['l’oiseau', 'oiseau'],
    ['une pomme', 'pomme'],
    ['les cailloux', 'caillou'],
    ['the queen', 'reine'],
    ['derrière', 'derriere'],
    ['le pluviomètre', 'pluviometre'],
    ['rouge', 'couleur:#e4572e'],
    ['blue', 'couleur:#3b7fc4'],
    ['un dinosaure', null],
    ['Le chat dort sur le canapé du salon.', null],
    ['', null],
]);

it('a un dessin SVG valide pour chaque mot de l’index', function () {
    $dessins = array_unique(array_values(Imagier::mots()));

    expect($dessins)->not->toBeEmpty();

    foreach ($dessins as $dessin) {
        $chemin = resource_path("imagier/{$dessin}.svg");

        expect($chemin)->toBeFile()
            ->and(simplexml_load_string((string) file_get_contents($chemin)))->not->toBeFalse("{$dessin}.svg n’est pas un SVG valide");
    }
});

it('montre le dessin dans la bulle, décoratif, à côté du texte', function () {
    $this->blade('<x-exercices.bulles :payload="$payload" modele="reponse" />', [
        'payload' => ['consigne' => 'Touche les animaux.', 'bulles' => ['le chat', 'la table', 'une idée']],
    ])
        ->assertSee('class="imagier" aria-hidden="true"', false)
        ->assertSee('le chat')
        ->assertSee('une idée');
});

it('ne met un dessin que sur une carte de chaque paire du memory', function () {
    $vue = $this->blade('<x-exercices.paires :payload="$payload" modele="reponse" />', [
        'payload' => ['consigne' => 'Retrouve les paires.', 'paires' => [['a cat', 'un chat'], ['a dog', 'un chien'], ['red', 'rouge']]],
    ]);

    expect(substr_count((string) $vue, 'imagier'))->toBe(3);
});
