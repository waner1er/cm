<?php

namespace App\Ai\Agents;

use App\Models\Notion;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Attributes\UseSmartestModel;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;

/**
 * Lit le PDF officiel d'une matière et propose son référentiel CM1 (domaines → notions).
 *
 * Développement uniquement : le résultat est écrit en YAML puis relu à la main.
 */
#[Provider(Lab::Anthropic)]
#[UseSmartestModel]
#[MaxTokens(32000)]
#[Timeout(600)]
class ExtracteurProgramme implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): string
    {
        return file_get_contents(resource_path('prompts/programme-extraire.md'));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reference_bo' => $schema->string()->description('Référence du texte officiel, ex. « BO n° 16 du 17 avril 2025 »')->required(),
            'domaines' => $schema->array()->items($schema->object([
                'slug' => $schema->string()->description('kebab-case ASCII, unique dans la matière')->required(),
                'nom' => $schema->string()->required(),
                'notions' => $schema->array()->items($schema->object([
                    'slug' => $schema->string()->description('kebab-case ASCII préfixé par le préfixe de la matière')->required(),
                    'titre' => $schema->string()->required(),
                    'objectifs' => $schema->array()->items($schema->string())->required(),
                    'periode_conseillee' => $schema->string()->enum(Notion::PERIODES)->required(),
                    'types_exercices_adaptes' => $schema->array()->items($schema->string()->enum(Notion::TYPES_EXERCICES))->required(),
                    'reference_bo' => $schema->string()->description('Section ou page du texte officiel')->required(),
                ]))->required(),
            ]))->required(),
        ];
    }
}
