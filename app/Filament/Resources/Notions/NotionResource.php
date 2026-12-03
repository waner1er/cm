<?php

namespace App\Filament\Resources\Notions;

use App\Filament\Resources\Notions\Pages\ManageNotions;
use App\Filament\Resources\Notions\Schemas\NotionForm;
use App\Filament\Resources\Notions\Tables\NotionsTable;
use App\Models\Notion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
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
        return NotionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NotionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageNotions::route('/'),
        ];
    }
}
