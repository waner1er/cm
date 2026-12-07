{{--
    Lecture et compréhension : le texte, puis ses sous-questions rendues par les composants des types simples
    (modèle `reponse.questions.{n}`). Mêmes props que <x-exercices.qcm>.
--}}
@props(['payload', 'modele' => null, 'solution' => null, 'reponse' => []])

@php
    use App\Exercises\Types\LectureComprehension;

    $composants = ['qcm' => 'exercices.qcm', 'vrai_faux' => 'exercices.vrai-faux', 'saisie_courte' => 'exercices.saisie-courte'];
@endphp

<div class="space-y-6">
    <article class="space-y-3 rounded-xl border border-amber-200 bg-amber-50/60 p-5 text-lg leading-relaxed">
        @if (! empty($payload['titre']))
            <h3 class="text-xl font-bold">{{ $payload['titre'] }}</h3>
        @endif

        @foreach (preg_split('/\R\s*\R/u', trim($payload['texte'])) as $paragraphe)
            <p class="whitespace-pre-line">{{ $paragraphe }}</p>
        @endforeach

        @if (! empty($payload['source']))
            <p class="text-right text-sm text-slate-600 italic">{{ $payload['source'] }}</p>
        @endif
    </article>

    <ol class="space-y-6">
        @foreach ($payload['questions'] as $rang => $question)
            <li wire:key="question-{{ $rang }}" class="flex gap-3">
                <span class="mt-1 flex size-8 shrink-0 items-center justify-center rounded-full bg-sky-100 font-bold text-sky-800">{{ $rang + 1 }}</span>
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
