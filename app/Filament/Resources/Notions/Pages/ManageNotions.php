<?php

namespace App\Filament\Resources\Notions\Pages;

use App\Filament\Resources\Notions\NotionResource;
use Filament\Resources\Pages\ManageRecords;

/**
 * Pas de création ici : le référentiel naît des YAML (`programme:importer`).
 */
class ManageNotions extends ManageRecords
{
    protected static string $resource = NotionResource::class;
}
