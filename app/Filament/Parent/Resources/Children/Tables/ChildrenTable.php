<?php

namespace App\Filament\Parent\Resources\Children\Tables;

use App\Models\Child;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ChildrenTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prenom')
                    ->label('Prénom')
                    ->searchable(),
                TextColumn::make('avatar')
                    ->label('Avatar')
                    ->formatStateUsing(fn (?string $state): string => Child::AVATARS[$state] ?? '—'),
                TextColumn::make('niveau'),
                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->date('d/m/Y'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Suivi'),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
