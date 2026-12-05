<?php

namespace App\Filament\Parent\Widgets;

use App\Filament\Parent\Resources\Children\ChildResource;
use App\Models\Child;
use App\Progression\Activite;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tableau de bord parent : activité de chaque enfant sur 7 jours, notions en difficulté sur 30 jours.
 */
class ActiviteEnfants extends TableWidget
{
    public const JOURS_ACTIVITE = 7;

    public const JOURS_DIFFICULTES = 30;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Activité des 7 derniers jours';

    /**
     * Résumés déjà calculés, par id d'enfant (une seule requête par enfant et par rendu).
     *
     * @var array<int, array{temps_ms: int, seances: int, matieres: list<string>}>
     */
    private array $resumes = [];

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Child::query()->whereBelongsTo(auth()->user())->orderBy('prenom'))
            ->paginated(false)
            ->columns([
                TextColumn::make('prenom')
                    ->label('Enfant')
                    ->weight('bold'),
                TextColumn::make('temps')
                    ->label('Temps passé')
                    ->state(fn (Child $record): string => self::duree($this->resume($record)['temps_ms'])),
                TextColumn::make('seances')
                    ->label('Séances')
                    ->state(fn (Child $record): int => $this->resume($record)['seances']),
                TextColumn::make('matieres')
                    ->label('Matières travaillées')
                    ->state(fn (Child $record): array => $this->resume($record)['matieres'])
                    ->badge()
                    ->placeholder('Aucune'),
                TextColumn::make('difficultes')
                    ->label('Notions en difficulté (30 jours)')
                    ->state(fn (Child $record): array => collect(app(Activite::class)->notionsEnDifficulte($record, now()->subDays(self::JOURS_DIFFICULTES)))
                        ->map(fn (array $difficulte): string => "{$difficulte['notion']->titre} ({$difficulte['taux']} % de réussite)")
                        ->all())
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->color('danger')
                    ->placeholder('Aucune'),
            ])
            ->recordUrl(fn (Child $record): string => ChildResource::getUrl('view', ['record' => $record]));
    }

    /**
     * Durée lisible : « 0 min », « 25 min », « 1 h 05 ».
     */
    public static function duree(int $millisecondes): string
    {
        $minutes = intdiv($millisecondes, 60_000);

        if ($minutes < 60) {
            return "{$minutes} min";
        }

        return sprintf('%d h %02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * @return array{temps_ms: int, seances: int, matieres: list<string>}
     */
    private function resume(Child $enfant): array
    {
        return $this->resumes[$enfant->id] ??= app(Activite::class)->resume($enfant, now()->subDays(self::JOURS_ACTIVITE - 1)->startOfDay());
    }
}
