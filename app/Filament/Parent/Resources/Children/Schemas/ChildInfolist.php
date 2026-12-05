<?php

namespace App\Filament\Parent\Resources\Children\Schemas;

use App\Filament\Parent\Widgets\ActiviteEnfants;
use App\Models\Child;
use App\Models\Subject;
use App\Progression\Activite;
use App\Progression\SuiviProgression;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ChildInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Activité des 7 derniers jours')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('temps')
                            ->label('Temps passé')
                            ->state(fn (Child $record): string => ActiviteEnfants::duree(self::resume($record)['temps_ms'])),
                        TextEntry::make('seances')
                            ->label('Séances')
                            ->state(fn (Child $record): int => self::resume($record)['seances']),
                        TextEntry::make('matieres')
                            ->label('Matières travaillées')
                            ->state(fn (Child $record): array => self::resume($record)['matieres'])
                            ->badge()
                            ->placeholder('Aucune'),
                    ]),
                Section::make('Notions en difficulté (30 jours)')
                    ->schema([
                        TextEntry::make('difficultes')
                            ->hiddenLabel()
                            ->state(fn (Child $record): array => collect(app(Activite::class)->notionsEnDifficulte($record, now()->subDays(ActiviteEnfants::JOURS_DIFFICULTES)))
                                ->map(fn (array $difficulte): string => "{$difficulte['notion']->titre} : {$difficulte['taux']} % de réussite sur {$difficulte['tentatives']} réponses")
                                ->all())
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->color('danger')
                            ->placeholder('Aucune'),
                    ]),
                Section::make('Maîtrise par matière')
                    ->description('Moyenne des scores de toutes les notions de l’année (une notion pas encore travaillée compte zéro).')
                    ->columns(4)
                    ->schema(fn (): array => Subject::query()->orderBy('ordre')->get()
                        ->map(fn (Subject $matiere): TextEntry => TextEntry::make("matiere_{$matiere->id}")
                            ->label("{$matiere->icone} {$matiere->nom}")
                            ->state(fn (Child $record): string => (app(SuiviProgression::class)->pourcentagesParMatiere($record)[$matiere->id] ?? 0).' %'))
                        ->all()),
            ]);
    }

    /**
     * @return array{temps_ms: int, seances: int, matieres: list<string>}
     */
    private static function resume(Child $enfant): array
    {
        return app(Activite::class)->resume($enfant, now()->subDays(ActiviteEnfants::JOURS_ACTIVITE - 1)->startOfDay());
    }
}
