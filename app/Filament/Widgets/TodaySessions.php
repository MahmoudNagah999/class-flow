<?php

namespace App\Filament\Widgets;

use App\Models\Session;
use App\Tenancy\SubscriptionAccess;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TodaySessions extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return ! app(SubscriptionAccess::class)->isBlocked();
    }

    protected function getTableHeading(): ?string
    {
        return __('dashboard.today_sessions');
    }

    public function table(Table $table): Table
    {
        $timezone = app(TenantContext::class)->timezone();
        $today = CarbonImmutable::now($timezone)->startOfDay();

        return $table
            ->query(fn (): Builder => Session::query()
                ->with('teachingGroup')
                ->where('starts_at', '>=', $today->utc())
                ->where('starts_at', '<', $today->addDay()->utc())
                ->where('status', '!=', 'cancelled')
                ->orderBy('starts_at'))
            ->columns([
                TextColumn::make('starts_at')
                    ->label(__('dashboard.time'))
                    ->dateTime()
                    ->formatStateUsing(function (TextColumn $column, CarbonInterface|string|null $state) use ($timezone): ?string {
                        if ($state === null) {
                            return null;
                        }

                        return CarbonImmutable::parse($state)
                            ->setTimezone($timezone)
                            ->translatedFormat($column->getTable()->getDefaultDateTimeDisplayFormat());
                    })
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
