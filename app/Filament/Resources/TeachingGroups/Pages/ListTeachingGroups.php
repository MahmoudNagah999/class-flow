<?php

namespace App\Filament\Resources\TeachingGroups\Pages;

use App\Filament\Resources\TeachingGroups\TeachingGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTeachingGroups extends ListRecords
{
    protected static string $resource = TeachingGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
