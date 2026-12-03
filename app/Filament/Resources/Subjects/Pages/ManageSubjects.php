<?php

namespace App\Filament\Resources\Subjects\Pages;

use App\Filament\Resources\Subjects\SubjectResource;
use Filament\Resources\Pages\ManageRecords;

/**
 * Pas de création ici : le référentiel naît des YAML (`programme:importer`).
 */
class ManageSubjects extends ManageRecords
{
    protected static string $resource = SubjectResource::class;
}
