<?php

namespace App\Filament\Parent\Resources\Drawings\Pages;

use App\Filament\Parent\Resources\Drawings\DrawingResource;
use Filament\Resources\Pages\ListRecords;

class ListDrawings extends ListRecords
{
    protected static string $resource = DrawingResource::class;
}
