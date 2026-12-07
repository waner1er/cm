{{--
    Tableau de conjugaison : le pronom est affiché, l'enfant tape la forme du verbe.
    Après correction, chaque forme est juste ou « pas encore », et la bonne forme est surlignée à côté.
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Normaliseur;
    use App\Exercises\Types\ConjugaisonTableau;

    $apercu = $modele === null;
    $ignorerAccents = (bool) ($solution['ignorer_accents'] ?? false);
@endphp

<div class="flex flex-col gap-4">
    <p class="text-xl font-bold">
        {{ $payload['consigne'] ?? 'Conjugue le verbe au temps demandé.' }}
    </p>
    <p class="text-lg">
        <span class="rounded-cadre bg-surface-2 px-2 py-1 font-bold">{{ $payload['verbe'] }}</span>
        au <span class="font-bold">{{ $payload['temps'] }}</span>
    </p>

    <table class="w-full max-w-lg">
        <tbody>
            @foreach ($payload['personnes'] as $rang => $personne)
                @php
                    $saisie = (string) ($reponse['formes'][$rang] ?? '');
                    $acceptees = $solution['formes'][$rang] ?? [];
                    $juste = $solution !== null && ! $apercu
                        ? Normaliseur::correspond(ConjugaisonTableau::sansPronom($saisie, $personne), $acceptees, $ignorerAccents)
                        : null;
                    $etat = match ($juste) {
                        true => 'juste',
                        false => 'pasencore',
                        null => $apercu && $solution !== null ? 'correction' : null,
                    };
                @endphp
                <tr wire:key="personne-{{ $rang }}">
                    <th scope="row" class="w-28 py-1.5 pr-3 text-left text-lg font-bold text-encre-douce">
                        <label for="forme-{{ $modele ?? 'apercu' }}-{{ $rang }}">{{ $personne }}</label>
                    </th>
                    <td class="py-1.5">
                        <input
                            id="forme-{{ $modele ?? 'apercu' }}-{{ $rang }}"
                            type="text"
                            autocomplete="off"
                            autocapitalize="off"
                            spellcheck="false"
                            class="trou m-0! w-full! text-lg"
                            @if ($etat) data-etat="{{ $etat }}" @endif
                            @if ($modele) wire:model="{{ $modele }}.formes.{{ $rang }}" @endif
                            @if ($modele && $solution === null && $loop->first) autofocus @endif
                            @disabled($solution !== null)
                            @if ($apercu && $solution !== null) value="{{ $acceptees[0] ?? '' }}" @endif
                        >
                    </td>
                    <td class="w-36 py-1.5 pl-3 text-lg">
                        @if ($juste === false)
                            <span class="sr-only">Bonne réponse :</span>
                            <span class="surligne font-bold">{{ $acceptees[0] }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
