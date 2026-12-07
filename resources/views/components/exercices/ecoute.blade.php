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

<div class="space-y-6">
    @if (! empty($payload['consigne']))
        <p class="text-xl font-semibold">{{ $payload['consigne'] }}</p>
    @endif

    <div
        wire:ignore
        x-data="lectureAVoixHaute({ texte: @js($payload['texte']), langue: @js($payload['langue']) })"
        class="flex flex-wrap items-center gap-3"
    >
        <template x-if="disponible">
            <div class="flex flex-wrap gap-3">
                <button type="button" x-on:click="lire(1)" class="rounded-xl bg-violet-600 px-5 py-3 text-lg font-semibold text-white hover:bg-violet-700" :class="enCours && 'animate-pulse'">
                    🔊 Écouter
                </button>
                <button type="button" x-on:click="lire(0.6)" class="rounded-xl border-2 border-violet-300 bg-white px-5 py-3 text-lg font-semibold text-violet-800 hover:bg-violet-50">
                    🐢 Plus lentement
                </button>
            </div>
        </template>
        <template x-if="! disponible">
            <p class="rounded-xl bg-amber-50 p-4 text-amber-900">Ce navigateur ne sait pas lire à voix haute. Demande à un adulte de te lire : « {{ $payload['texte'] }} »</p>
        </template>
    </div>

    @if ($solution !== null)
        <p class="rounded-xl bg-violet-50 p-4 text-violet-900"><span class="font-semibold">Texte entendu :</span> {{ $payload['texte'] }}</p>
    @endif

    @if (Ecoute::avecChoix($payload))
        <x-exercices.qcm :payload="$question" :modele="$modele" :solution="$solution" :reponse="$reponse" />
    @else
        <x-exercices.saisie-courte :payload="$question" :modele="$modele" :solution="$solution" :reponse="$reponse" :autofocus="false" />
    @endif
</div>
