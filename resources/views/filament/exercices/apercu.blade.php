{{--
    Aperçu admin d'un exercice : le composant de l'enfant, avec la bonne réponse affichée,
    dans l'univers par défaut (les composants tirent leurs couleurs et leurs états du thème enfant).
--}}
@php
    $type = app(\App\Exercises\RegistreTypes::class)->get($exercice->type);
    $univers = \App\Support\Univers::defaut();
@endphp

<div data-univers="{{ $univers->value }}" class="flex flex-col gap-4 rounded-cadre bg-fond p-4 font-texte text-encre">
    <div class="cadre flex flex-col gap-6 p-6">
        <x-dynamic-component
            :component="$type->component()"
            :payload="$exercice->payload"
            :solution="$exercice->solution"
        />
    </div>

    @if (filled($exercice->indice))
        <aside class="indice max-w-none!" aria-label="Indice">
            <p class="indice-titre">Indice</p>
            <p class="m-0">{{ $exercice->indice }}</p>
        </aside>
    @endif

    @if (filled($exercice->explication))
        <p class="retour"><span><span class="font-bold">Explication :</span> {{ $exercice->explication }}</span></p>
    @endif
</div>
