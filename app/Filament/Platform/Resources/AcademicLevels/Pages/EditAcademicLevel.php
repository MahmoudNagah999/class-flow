<?php

namespace App\Filament\Platform\Resources\AcademicLevels\Pages;

use App\Filament\Platform\Resources\AcademicLevels\AcademicLevelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAcademicLevel extends EditRecord
{
    protected static string $resource = AcademicLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
