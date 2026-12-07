<?php

namespace App\Filament\Parent\Resources\Drawings;

use App\Filament\Parent\Resources\Drawings\Pages\EditDrawing;
use App\Filament\Parent\Resources\Drawings\Pages\ListDrawings;
use App\Filament\Parent\Resources\Drawings\Schemas\DrawingForm;
use App\Filament\Parent\Resources\Drawings\Tables\DrawingsTable;
use App\Models\Drawing;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dessins libres des enfants du parent connecté : le parent coche la grille de critères,
 * met des étoiles et un commentaire (voir `Drawing::corriger`).
 */
class DrawingResource extends Resource
{
    protected static ?string $model = Drawing::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static ?string $modelLabel = 'dessin';

    protected static ?string $pluralModelLabel = 'dessins';

    protected static ?string $navigationLabel = 'Dessins à corriger';

    /**
     * @return Builder<Drawing>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->pourParent(auth()->user())
            ->with(['attempt.exercise', 'attempt.practiceSession.child']);
    }

    public static function getNavigationBadge(): ?string
    {
        $nombre = static::getEloquentQuery()->enAttente()->count();

        return $nombre > 0 ? (string) $nombre : null;
    }

    public static function form(Schema $schema): Schema
    {
        return DrawingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DrawingsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDrawings::route('/'),
            'edit' => EditDrawing::route('/{record}/edit'),
        ];
    }
}
