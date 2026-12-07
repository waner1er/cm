{{--
    Marque d'état d'un élément d'exercice (option, étiquette, retour…) : l'icône du thème et son nom pour
    les lecteurs d'écran. À placer directement dans l'élément qui porte `data-etat`.
--}}
@props(['etat' => null])

@if ($etat)
    <span class="marque" aria-hidden="true"></span>
    <span class="sr-only">{{ match ($etat) {
        'juste' => 'Juste',
        'moitie' => 'À moitié juste',
        'pasencore' => 'Pas encore',
        'correction' => 'Bonne réponse',
        'selectionne' => 'Sélectionné',
        default => '',
    } }}</span>
@endif
