<?php

namespace App\Filament\Resources\Sessions\Pages;

use App\Filament\Resources\Sessions\SessionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSessions extends ListRecords
{
    protected static string $resource = SessionResource::class;

    public function getTabs(): array
    {
        return [
            'upcoming' => Tab::make(__('app.tabs.upcoming'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('starts_at', '>=', now('UTC'))
                    ->orderBy('starts_at')
                    ->orderBy('id')),
            'past' => Tab::make(__('app.tabs.past'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('starts_at', '<', now('UTC'))
                    ->orderByDesc('starts_at')
                    ->orderByDesc('id')),
            'all' => Tab::make(__('app.tabs.all')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
