<?php

namespace App\Filament\Resources\Notions;

use App\Filament\Resources\Notions\Pages\ManageNotions;
use App\Models\Notion;
use App\Models\Subject;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Notions du référentiel : lecture, filtres et ajustements (titre, objectifs, période, types).
 */
class NotionResource extends Resource
{
    protected static ?string $model = Notion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|UnitEnum|null $navigationGroup = 'Référentiel';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'titre';

    /**
     * @return Builder<Notion>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('domain.subject');
    }

    public static function form(Schema $schema): Schema
    {
        $types = array_combine(Notion::TYPES_EXERCICES, Notion::TYPES_EXERCICES);

        return $schema
            ->components([
                TextInput::make('titre')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Repeater::make('objectifs')
                    ->simple(Textarea::make('objectif')->required()->rows(2))
                    ->minItems(1)
                    ->required()
                    ->columnSpanFull(),
                Select::make('periode')
                    ->label('Période conseillée')
                    ->options(array_combine(Notion::PERIODES, Notion::PERIODES)),
                TextInput::make('reference_bo')
                    ->label('Référence BO')
                    ->maxLength(255),
                CheckboxList::make('types_exercices')
                    ->label('Types d’exercices adaptés')
                    ->options($types)
                    ->columns(3)
                    ->minItems(1)
                    ->required()
                    ->columnSpanFull()
                    ->helperText('Les YAML de database/programme/ restent la source : reporter la modification dans le YAML, sinon le prochain import l’écrasera.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('titre')
            ->defaultSort('ordre')
            ->defaultGroup('domain.nom')
            ->columns([
                TextColumn::make('titre')
                    ->searchable()
                    ->description(fn (Notion $record): string => $record->slug),
                TextColumn::make('domain.subject.nom')
                    ->label('Matière'),
                TextColumn::make('periode')
                    ->label('Période')
                    ->badge()
                    ->sortable(),
                TextColumn::make('objectifs')
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->wrap(),
                TextColumn::make('types_exercices')
                    ->label('Types')
                    ->badge()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('matiere')
                    ->label('Matière')
                    ->options(fn (): array => Subject::query()->orderBy('ordre')->pluck('nom', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'],
                        fn (Builder $query, string $matiere): Builder => $query->whereRelation('domain', 'subject_id', $matiere),
                    )),
                SelectFilter::make('periode')
                    ->label('Période')
                    ->options(array_combine(Notion::PERIODES, Notion::PERIODES)),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageNotions::route('/'),
        ];
    }
}
