<?php

namespace App\Filament\Resources\TeachingGroups\Pages;

use App\Filament\Resources\TeachingGroups\TeachingGroupResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTeachingGroup extends ViewRecord
{
    protected static string $resource = TeachingGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
