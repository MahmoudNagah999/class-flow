<?php

namespace App\Filament\Widgets;

use App\Models\Session;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class TodaySessions extends TableWidget
{
    protected function getTableHeading(): ?string
    {
        return __('dashboard.today_sessions');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Session::query()
                ->with('teachingGroup')
                ->whereDate('starts_at', Carbon::today())
                ->where('status', '!=', 'cancelled')
                ->orderBy('starts_at'))
            ->columns([
                TextColumn::make('starts_at')
                    ->label(__('dashboard.time'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('teachingGroup.name')
                    ->label(__('dashboard.teaching_group'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('dashboard.status'))
                    ->badge(),
            ]);
    }
}
