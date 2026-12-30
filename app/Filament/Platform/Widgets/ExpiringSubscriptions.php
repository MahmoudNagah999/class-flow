<?php

namespace App\Filament\Platform\Widgets;

use App\Models\Subscription;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ExpiringSubscriptions extends TableWidget
{
    /**
     * Number of days ahead that counts as ending soon.
     */
    public const WARNING_DAYS = 3;

    protected static ?int $sort = 3;

    protected function getTableHeading(): ?string
    {
        return 'Subscriptions ending within '.self::WARNING_DAYS.' days';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Subscription::query()
                ->with(['tenant', 'plan'])
                ->endingWithin(self::WARNING_DAYS)
                ->orderBy('ends_at'))
            ->columns([
                TextColumn::make('tenant.name')
                    ->label('Teacher workspace')
                    ->searchable(),
                TextColumn::make('plan.display_name')
                    ->label('Plan')
                    ->placeholder('Trial'),
                TextColumn::make('ends_at')
                    ->label('Ends at')
                    ->dateTime()
                    ->sortable(),
            ]);
    }
}
