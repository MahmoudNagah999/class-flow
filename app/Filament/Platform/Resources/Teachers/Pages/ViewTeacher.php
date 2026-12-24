<?php

namespace App\Filament\Platform\Resources\Teachers\Pages;

use App\Filament\Platform\Resources\Teachers\Actions\ExtendSubscriptionAction;
use App\Filament\Platform\Resources\Teachers\Actions\ReactivateSubscriptionAction;
use App\Filament\Platform\Resources\Teachers\Actions\RecordPaymentAction;
use App\Filament\Platform\Resources\Teachers\Actions\SuspendSubscriptionAction;
use App\Filament\Platform\Resources\Teachers\TeacherResource;
use Filament\Resources\Pages\ViewRecord;

class ViewTeacher extends ViewRecord
{
    protected static string $resource = TeacherResource::class;

    protected function getHeaderActions(): array
    {
        return [
            RecordPaymentAction::make(),
            ExtendSubscriptionAction::make(),
            SuspendSubscriptionAction::make(),
            ReactivateSubscriptionAction::make(),
        ];
    }
}
