{{--
    Écoute : le texte est lu par la synthèse vocale du navigateur (Web Speech API), puis l'enfant répond
    à une question à choix ou tape ce qu'il a entendu. Le texte n'apparaît qu'après la correction (ou en aperçu).
    Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Types\Ecoute;

    $question = Ecoute::question($payload);
@endphp

<div class="flex flex-col gap-6">
    @if (! empty($payload['consigne']))
        <p class="text-xl font-bold">{{ $payload['consigne'] }}</p>
    @endif

    <div
        wire:ignore
        x-data="lectureAVoixHaute({ texte: @js($payload['texte']), langue: @js($payload['langue']) })"
        class="flex flex-wrap items-center gap-3"
    >
        <template x-if="disponible">
            <div class="flex flex-wrap gap-3">
                <button type="button" x-on:click="lire(1)" class="bouton bouton--principal" :class="enCours && 'animate-pulse'">
                    <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9 H8 L13 5 V19 L8 15 H4 Z" fill="currentColor"/><path d="M16.5 8.5 C18 10 18 14 16.5 15.5 M19 6 C22 9 22 15 19 18"/></svg>
                    Écouter
                </button>
                <button type="button" x-on:click="lire(0.6)" class="bouton">
                    Plus lentement
                </button>
            </div>
        </template>
        <template x-if="! disponible">
            <p class="rounded-cadre bg-surface-2 p-4">Ce navigateur ne sait pas lire à voix haute. Demande à un adulte de te lire : « {{ $payload['texte'] }} »</p>
        </template>
    </div>

    @if ($solution !== null)
        <p class="rounded-cadre bg-surface-2 p-4"><span class="font-bold">Texte entendu :</span> {{ $payload['texte'] }}</p>
    @endif

    @if (Ecoute::avecChoix($payload))
        <x-exercices.qcm :payload="$question" :modele="$modele" :solution="$solution" :reponse="$reponse" />
    @else
        <x-exercices.saisie-courte :payload="$question" :modele="$modele" :solution="$solution" :reponse="$reponse" :autofocus="false" />
    @endif
</div>
