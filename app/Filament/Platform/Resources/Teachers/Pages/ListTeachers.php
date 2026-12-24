<?php

namespace App\Filament\Platform\Resources\Teachers\Pages;

use App\Filament\Platform\Resources\Teachers\TeacherResource;
use Filament\Resources\Pages\ListRecords;

class ListTeachers extends ListRecords
{
    protected static string $resource = TeacherResource::class;
}
