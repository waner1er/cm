{{-- Aperçu admin d'un exercice : le composant de l'enfant, avec la bonne réponse affichée. --}}
@php
    $type = app(\App\Exercises\RegistreTypes::class)->get($exercice->type);
@endphp

<div class="space-y-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 text-slate-900">
        <x-dynamic-component
            :component="$type->component()"
            :payload="$exercice->payload"
            :solution="$exercice->solution"
        />
    </div>

    @if (filled($exercice->indice))
        <p class="rounded-xl bg-amber-50 p-4 text-amber-900"><span class="font-semibold">Indice :</span> {{ $exercice->indice }}</p>
    @endif

    @if (filled($exercice->explication))
        <p class="rounded-xl bg-green-50 p-4 text-green-900"><span class="font-semibold">Explication :</span> {{ $exercice->explication }}</p>
    @endif
</div>
