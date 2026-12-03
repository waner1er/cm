<?php

namespace App\Filament\Resources\Exercises\Schemas;

use App\Exercises\RegistreTypes;
use App\Exercises\StatutExercice;
use Closure;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ExerciseForm
{
    /**
     * Niveaux de difficulté d'un exercice.
     *
     * @var array<int, string>
     */
    public const DIFFICULTES = [1 => 'Facile', 2 => 'Moyen', 3 => 'Difficile'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('ref')
                    ->label('Référence')
                    ->disabled()
                    ->dehydrated(false)
                    ->visibleOn('edit')
                    ->columnSpanFull(),
                Select::make('notion_id')
                    ->label('Notion')
                    ->relationship('notion', 'titre')
                    ->searchable()
                    ->required()
                    ->columnSpanFull(),
                Select::make('type')
                    ->options(fn (RegistreTypes $registre): array => $registre->options())
                    ->required(),
                Select::make('difficulte')
                    ->label('Difficulté')
                    ->options(self::DIFFICULTES)
                    ->default(1)
                    ->required(),
                Select::make('statut')
                    ->options(self::statuts())
                    ->default(StatutExercice::Brouillon->value)
                    ->required()
                    ->live(),
                Textarea::make('motif_rejet')
                    ->label('Motif du rejet')
                    ->rows(2)
                    ->visible(fn (Get $get): bool => $get('statut') === StatutExercice::Rejete->value || $get('statut') === StatutExercice::Rejete),
                self::json('payload', 'Contenu (payload)'),
                self::json('solution', 'Solution')
                    ->rule(fn (Get $get, RegistreTypes $registre): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $registre): void {
                        $payload = json_decode((string) $get('payload'), true);
                        $solution = json_decode((string) $value, true);

                        if (! is_array($payload) || ! is_array($solution) || blank($get('type'))) {
                            return;
                        }

                        $erreurs = $registre->valider((string) $get('type'), $payload, $solution);

                        if ($erreurs !== []) {
                            $fail(implode(' ', $erreurs));
                        }
                    }),
                Textarea::make('explication')
                    ->helperText('Affichée après la réponse.')
                    ->rows(2)
                    ->columnSpanFull(),
                Textarea::make('indice')
                    ->helperText('Proposé avant la réponse, contre quelques points.')
                    ->rows(2)
                    ->columnSpanFull(),
            ])
            ->columns(3);
    }

    /**
     * @return array<string, string>
     */
    public static function statuts(): array
    {
        return collect(StatutExercice::cases())
            ->mapWithKeys(fn (StatutExercice $statut): array => [$statut->value => $statut->libelle()])
            ->all();
    }

    /**
     * Champ JSON lié à une colonne castée en tableau.
     */
    private static function json(string $nom, string $libelle): CodeEditor
    {
        return CodeEditor::make($nom)
            ->label($libelle)
            ->language(Language::Json)
            ->formatStateUsing(fn (mixed $state): ?string => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : $state)
            ->dehydrateStateUsing(fn (?string $state): ?array => $state === null ? null : json_decode($state, true))
            ->rule('json')
            ->required()
            ->columnSpanFull();
    }
}
