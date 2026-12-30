<?php

namespace App\Filament\Platform\Resources\SubscriptionRequests\Pages;

use App\Filament\Platform\Resources\SubscriptionRequests\SubscriptionRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListSubscriptionRequests extends ListRecords
{
    protected static string $resource = SubscriptionRequestResource::class;
}
