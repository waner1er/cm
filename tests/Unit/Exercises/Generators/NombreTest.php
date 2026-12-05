<?php

use App\Exercises\Generators\Nombre;

it('écrit les nombres à la française', function (array $arguments, string $attendu) {
    expect(Nombre::ecrire(...$arguments))->toBe($attendu);
})->with([
    'entier' => [[7], '7'],
    'milliers séparés par une espace fine' => [[1234567], "1\u{202F}234\u{202F}567"],
    'centièmes' => [[1234, 2], '12,34'],
    'zéro final retiré' => [[1250, 2], '12,5'],
    'décimal qui tombe juste' => [[1200, 2], '12'],
    'zéro final gardé sur demande' => [[1250, 2, true], '12,50'],
    'moins d’une unité' => [[5, 3], '0,005'],
]);
