<?php

namespace App\Filament\Parent\Resources\Children;

use App\Filament\Parent\Resources\Children\Pages\ManageChildren;
use App\Filament\Parent\Resources\Children\Pages\ViewChild;
use App\Filament\Parent\Resources\Children\RelationManagers\AttemptsRelationManager;
use App\Filament\Parent\Resources\Children\RelationManagers\NotionMasteriesRelationManager;
use App\Filament\Parent\Resources\Children\Schemas\ChildForm;
use App\Filament\Parent\Resources\Children\Schemas\ChildInfolist;
use App\Filament\Parent\Resources\Children\Tables\ChildrenTable;
use App\Models\Child;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Profils enfants du parent connecté (jamais ceux des autres parents).
 */
class ChildResource extends Resource
{
    protected static ?string $model = Child::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'prenom';

    protected static ?string $modelLabel = 'enfant';

    protected static ?string $pluralModelLabel = 'enfants';

    protected static ?string $navigationLabel = 'Mes enfants';

    /**
     * @return Builder<Child>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereBelongsTo(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return ChildForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ChildInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ChildrenTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            NotionMasteriesRelationManager::class,
            AttemptsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageChildren::route('/'),
            'view' => ViewChild::route('/{record}'),
        ];
    }
}
