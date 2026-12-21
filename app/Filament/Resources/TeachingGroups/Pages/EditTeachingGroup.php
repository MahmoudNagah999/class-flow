<?php

namespace App\Filament\Resources\TeachingGroups\Pages;

use App\Filament\Resources\TeachingGroups\TeachingGroupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTeachingGroup extends EditRecord
{
    protected static string $resource = TeachingGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
