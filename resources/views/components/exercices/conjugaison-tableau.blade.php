{{--
    Tableau de conjugaison : le pronom est affiché, l'enfant tape la forme du verbe.
    Après correction, chaque ligne est colorée et la bonne forme s'affiche à côté d'une erreur.
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Normaliseur;
    use App\Exercises\Types\ConjugaisonTableau;

    $apercu = $modele === null;
    $ignorerAccents = (bool) ($solution['ignorer_accents'] ?? false);
@endphp

<div class="space-y-4">
    <p class="text-xl font-semibold">
        {{ $payload['consigne'] ?? 'Conjugue le verbe au temps demandé.' }}
    </p>
    <p class="text-lg">
        <span class="rounded-lg bg-sky-50 px-2 py-1 font-semibold text-sky-900">{{ $payload['verbe'] }}</span>
        au <span class="font-semibold">{{ $payload['temps'] }}</span>
    </p>

    <table class="w-full max-w-md">
        <tbody>
            @foreach ($payload['personnes'] as $rang => $personne)
                @php
                    $saisie = (string) ($reponse['formes'][$rang] ?? '');
                    $acceptees = $solution['formes'][$rang] ?? [];
                    $juste = $solution !== null && ! $apercu
                        ? Normaliseur::correspond(ConjugaisonTableau::sansPronom($saisie, $personne), $acceptees, $ignorerAccents)
                        : null;
                @endphp
                <tr wire:key="personne-{{ $rang }}">
                    <th scope="row" class="w-32 py-1 pr-3 text-left text-lg font-medium text-slate-600">
                        <label for="forme-{{ $modele ?? 'apercu' }}-{{ $rang }}">{{ $personne }}</label>
                    </th>
                    <td class="py-1">
                        <input
                            id="forme-{{ $modele ?? 'apercu' }}-{{ $rang }}"
                            type="text"
                            autocomplete="off"
                            autocapitalize="off"
                            spellcheck="false"
                            @class([
                                'w-full rounded-lg border-2 bg-white px-3 py-2 text-lg focus:border-sky-600 focus:outline-none disabled:opacity-100',
                                'border-slate-300' => $juste === null,
                                'border-green-600 bg-green-50' => $juste === true,
                                'border-red-500 bg-red-50' => $juste === false,
                            ])
                            @if ($modele) wire:model="{{ $modele }}.formes.{{ $rang }}" @endif
                            @if ($modele && $solution === null && $loop->first) autofocus @endif
                            @disabled($solution !== null)
                            @if ($apercu && $solution !== null) value="{{ $acceptees[0] ?? '' }}" @endif
                        >
                    </td>
                    <td class="w-40 py-1 pl-3 text-green-700">
                        @if ($juste === false)
                            {{ $acceptees[0] }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
