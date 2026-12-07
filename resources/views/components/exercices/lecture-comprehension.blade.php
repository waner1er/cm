{{--
    Lecture et compréhension : le texte, puis ses sous-questions rendues par les composants des types simples
    (modèle `reponse.questions.{n}`). Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Types\LectureComprehension;

    $composants = ['qcm' => 'exercices.qcm', 'vrai_faux' => 'exercices.vrai-faux', 'saisie_courte' => 'exercices.saisie-courte'];
@endphp

<div class="flex flex-col gap-6">
    <article class="cadre flex flex-col gap-3 p-5 text-lg leading-relaxed md:p-6">
        @if (! empty($payload['titre']))
            <h3 class="text-2xl">{{ $payload['titre'] }}</h3>
        @endif

        @foreach (preg_split('/\R\s*\R/u', trim($payload['texte'])) as $paragraphe)
            <p class="whitespace-pre-line">{{ $paragraphe }}</p>
        @endforeach

        @if (! empty($payload['source']))
            <p class="text-right text-sm text-encre-douce italic">{{ $payload['source'] }}</p>
        @endif
    </article>

    <ol class="flex flex-col gap-8">
        @foreach ($payload['questions'] as $rang => $question)
            <li wire:key="question-{{ $rang }}" class="flex gap-3">
                <span class="option-lettre mt-0.5 size-8! text-base!" aria-hidden="true">{{ $rang + 1 }}</span>
                <div class="min-w-0 flex-1">
                    <x-dynamic-component
                        :component="$composants[$question['type']]"
                        :payload="LectureComprehension::sousPayload($question)"
                        :modele="$modele ? $modele.'.questions.'.$rang : null"
                        :solution="$solution['questions'][$rang] ?? null"
                        :reponse="$reponse['questions'][$rang] ?? []"
                        :autofocus="false"
                    />
                </div>
            </li>
        @endforeach
    </ol>
</div>
