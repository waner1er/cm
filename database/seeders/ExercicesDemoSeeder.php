<?php

namespace Database\Seeders;

use App\Exercises\RegistreTypes;
use App\Exercises\SourceExercice;
use App\Exercises\StatutExercice;
use App\Models\Notion;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Exercices saisis à la main pour essayer le moteur (phase 2), en attendant les banques de la phase 3.
 * Une notion qui a déjà des exercices manuels est sautée : le seeder peut être relancé sans doublons.
 */
class ExercicesDemoSeeder extends Seeder
{
    public function run(RegistreTypes $registre): void
    {
        foreach (self::exercices() as $slug => $exercices) {
            $notion = Notion::query()->where('slug', $slug)->first();

            if ($notion === null) {
                $this->command?->warn("Notion « {$slug} » absente : lancer d'abord programme:importer.");

                continue;
            }

            if ($notion->exercises()->where('source', SourceExercice::Manuel)->exists()) {
                continue;
            }

            foreach ($exercices as $position => $exercice) {
                $erreurs = $registre->valider($exercice['type'], $exercice['payload'], $exercice['solution']);

                if ($erreurs !== []) {
                    throw new RuntimeException("{$slug} #{$position} : ".implode(' ', $erreurs));
                }

                $notion->exercises()->create([
                    ...$exercice,
                    'difficulte' => 1,
                    'statut' => StatutExercice::Valide,
                    'source' => SourceExercice::Manuel,
                ]);
            }

            $this->command?->info("{$slug} : ".count($exercices).' exercices.');
        }
    }

    /**
     * @return array<string, list<array{type: string, payload: array<string, mixed>, solution: array<string, mixed>, explication?: string, indice?: string}>>
     */
    public static function exercices(): array
    {
        return [
            'maths-faits-numeriques' => [
                [
                    'type' => 'qcm',
                    'payload' => ['question' => 'Combien font 7 × 8 ?', 'choix' => ['54', '56', '63', '48']],
                    'solution' => ['index' => 1],
                    'explication' => '7 × 8 = 56. Astuce : 5, 6, 7, 8 → 56 = 7 × 8.',
                    'indice' => '7 × 8, c’est 7 × 4 doublé.',
                ],
                [
                    'type' => 'saisie_courte',
                    'payload' => ['question' => '9 × 6 = …'],
                    'solution' => ['reponses' => ['54']],
                    'explication' => '9 × 6 = 10 × 6 − 6 = 60 − 6 = 54.',
                    'indice' => '9 × 6, c’est 10 × 6 moins 6.',
                ],
                [
                    'type' => 'saisie_courte',
                    'payload' => ['question' => 'Combien font 8 × 8 ?'],
                    'solution' => ['reponses' => ['64']],
                    'explication' => '8 × 8 = 64.',
                    'indice' => '8 × 8, c’est 8 × 4 doublé : 32 + 32.',
                ],
                [
                    'type' => 'vrai_faux',
                    'payload' => ['affirmation' => '6 × 9 = 56.'],
                    'solution' => ['valeur' => false],
                    'explication' => '6 × 9 = 54. C’est 7 × 8 qui fait 56.',
                ],
                [
                    'type' => 'qcm',
                    'payload' => ['question' => 'Lequel de ces nombres n’est pas dans la table de 4 ?', 'choix' => ['24', '32', '30', '36']],
                    'solution' => ['index' => 2],
                    'explication' => '4 × 7 = 28 et 4 × 8 = 32 : 30 n’est pas dans la table de 4.',
                    'indice' => 'Les nombres de la table de 4 sont tous pairs… mais pas tous les nombres pairs sont dans la table de 4.',
                ],
                [
                    'type' => 'texte_a_trous',
                    'payload' => ['consigne' => 'Complète les égalités.', 'texte' => '7 × ___ = 63 et ___ × 5 = 40'],
                    'solution' => ['trous' => [['9'], ['8']]],
                    'explication' => '7 × 9 = 63 et 8 × 5 = 40.',
                ],
            ],

            'fr-present' => [
                [
                    'type' => 'texte_a_trous',
                    'payload' => [
                        'consigne' => 'Choisis la bonne forme du verbe finir au présent.',
                        'texte' => 'Nous ___ nos devoirs avant le dîner.',
                        'choix' => [['finissons', 'finissez', 'finissent']],
                    ],
                    'solution' => ['trous' => [['finissons']]],
                    'explication' => 'Avec « nous », les verbes en -ir comme finir prennent -issons.',
                ],
                [
                    'type' => 'texte_a_trous',
                    'payload' => ['consigne' => 'Conjugue le verbe entre parenthèses au présent.', 'texte' => 'Les enfants ___ dans la cour. (jouer)'],
                    'solution' => ['trous' => [['jouent']]],
                    'explication' => '« Les enfants » = ils : ils jouent, avec -ent à la fin.',
                    'indice' => 'Le sujet est au pluriel : remplace-le par « ils ».',
                ],
                [
                    'type' => 'saisie_courte',
                    'payload' => ['question' => 'Conjugue le verbe aller au présent avec « ils ».'],
                    'solution' => ['reponses' => ['ils vont', 'vont']],
                    'explication' => 'Aller est irrégulier : je vais, tu vas, il va, nous allons, vous allez, ils vont.',
                    'indice' => 'Ça rime avec « ils font ».',
                ],
                [
                    'type' => 'qcm',
                    'payload' => ['question' => 'Quelle phrase est au présent ?', 'choix' => ['Je mangerai une pomme.', 'Je mange une pomme.', 'Je mangeais une pomme.']],
                    'solution' => ['index' => 1],
                    'explication' => '« Je mangerai » est au futur, « je mangeais » à l’imparfait.',
                ],
                [
                    'type' => 'vrai_faux',
                    'payload' => ['affirmation' => '« Vous faites » est le verbe faire conjugué au présent.'],
                    'solution' => ['valeur' => true],
                    'explication' => 'Faire au présent : je fais, tu fais, il fait, nous faisons, vous faites, ils font.',
                ],
                [
                    'type' => 'texte_a_trous',
                    'payload' => ['consigne' => 'Conjugue lire puis écrire au présent.', 'texte' => 'Tu ___ un livre et elle ___ une lettre.'],
                    'solution' => ['trous' => [['lis'], ['écrit']]],
                    'explication' => 'Tu lis (avec un s), elle écrit (avec un t).',
                    'indice' => 'Avec « tu », le verbe finit presque toujours par -s.',
                ],
            ],

            'sciences-dissolution' => [
                [
                    'type' => 'vrai_faux',
                    'payload' => ['affirmation' => 'Le sel se dissout dans l’eau.'],
                    'solution' => ['valeur' => true],
                    'explication' => 'On ne voit plus le sel, mais il est toujours là : l’eau est salée.',
                ],
                [
                    'type' => 'vrai_faux',
                    'payload' => ['affirmation' => 'Le sable se dissout dans l’eau.'],
                    'solution' => ['valeur' => false],
                    'explication' => 'Le sable reste visible et finit par tomber au fond : il ne se dissout pas.',
                ],
                [
                    'type' => 'qcm',
                    'payload' => ['question' => 'Lequel de ces solides ne se dissout pas dans l’eau ?', 'choix' => ['le sucre', 'le sel', 'le café moulu']],
                    'solution' => ['index' => 2],
                    'explication' => 'Les grains de café moulu restent dans l’eau : c’est pour ça qu’on utilise un filtre.',
                ],
                [
                    'type' => 'qcm',
                    'payload' => [
                        'question' => 'On ajoute du sel dans un verre d’eau, cuillère après cuillère. Que finit-il par se passer ?',
                        'choix' => ['Le sel ne se dissout plus et reste au fond.', 'L’eau devient solide.', 'Le sel continue de disparaître pour toujours.'],
                    ],
                    'solution' => ['index' => 0],
                    'explication' => 'L’eau ne peut dissoudre qu’une quantité limitée de sel : elle est saturée.',
                    'indice' => 'Une quantité d’eau ne peut pas dissoudre une quantité infinie de sel.',
                ],
                [
                    'type' => 'saisie_courte',
                    'payload' => ['question' => 'Comment dit-on d’une eau qui ne peut plus dissoudre de sel ? Elle est…'],
                    'solution' => ['reponses' => ['saturée', 'saturee'], 'ignorer_accents' => true],
                    'explication' => 'Une eau saturée ne peut plus dissoudre de sel : le sel en trop reste au fond.',
                    'indice' => 'Le mot commence par « sat… ».',
                ],
                [
                    'type' => 'vrai_faux',
                    'payload' => ['affirmation' => 'Quand le sucre est dissous dans l’eau, il a disparu.'],
                    'solution' => ['valeur' => false],
                    'explication' => 'Il est toujours là : l’eau a un goût sucré et la masse totale ne change pas.',
                ],
            ],

            'hg-chateau-seigneurie' => [
                [
                    'type' => 'qcm',
                    'payload' => ['question' => 'Le Moyen Âge commence en 476. En quelle année se termine-t-il ?', 'choix' => ['1789', '1492', '1000']],
                    'solution' => ['index' => 1],
                    'explication' => 'On fait finir le Moyen Âge en 1492, l’année où Christophe Colomb arrive en Amérique.',
                ],
                [
                    'type' => 'qcm',
                    'payload' => ['question' => 'À quoi servait d’abord un château fort ?', 'choix' => ['À protéger le seigneur et les habitants', 'À accueillir des touristes', 'À fabriquer le pain du village']],
                    'solution' => ['index' => 0],
                    'explication' => 'Le château protège, mais il montre aussi la puissance du seigneur et c’est là qu’il vit.',
                ],
                [
                    'type' => 'vrai_faux',
                    'payload' => ['affirmation' => 'Les terres d’un seigneur forment une seigneurie.'],
                    'solution' => ['valeur' => true],
                    'explication' => 'La seigneurie, ce sont les terres et les villages qui dépendent d’un seigneur.',
                ],
                [
                    'type' => 'texte_a_trous',
                    'payload' => [
                        'consigne' => 'Complète avec : donjon, douves, pont-levis.',
                        'texte' => 'Le ___ est la plus haute tour du château. Les ___ sont un fossé rempli d’eau. On les traverse par le ___.',
                        'choix' => [['donjon', 'douves', 'pont-levis'], ['donjon', 'douves', 'pont-levis'], ['donjon', 'douves', 'pont-levis']],
                    ],
                    'solution' => ['trous' => [['donjon'], ['douves'], ['pont-levis']]],
                    'explication' => 'Le donjon est le dernier refuge ; les douves et le pont-levis empêchent d’approcher.',
                ],
                [
                    'type' => 'vrai_faux',
                    'payload' => ['affirmation' => 'Les paysans habitaient tous à l’intérieur du château.'],
                    'solution' => ['valeur' => false],
                    'explication' => 'Ils vivaient dans les villages de la seigneurie et se réfugiaient au château en cas de danger.',
                ],
                [
                    'type' => 'qcm',
                    'payload' => ['question' => 'Comment appelle-t-on le travail gratuit que les paysans devaient faire pour le seigneur ?', 'choix' => ['la corvée', 'la dîme', 'le salaire']],
                    'solution' => ['index' => 0],
                    'explication' => 'La corvée est due au seigneur ; la dîme est une part des récoltes donnée à l’Église.',
                ],
            ],
        ];
    }
}
