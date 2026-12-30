<?php

namespace App\Filament\Platform\Resources\Teachers\Tables;

use App\Enums\SubscriptionStatus;
use App\Filament\Platform\Resources\Teachers\Actions\ExtendSubscriptionAction;
use App\Filament\Platform\Resources\Teachers\Actions\ReactivateSubscriptionAction;
use App\Filament\Platform\Resources\Teachers\Actions\RecordPaymentAction;
use App\Filament\Platform\Resources\Teachers\Actions\SuspendSubscriptionAction;
use App\Models\Subscription;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TeachersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('platform.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('platform.email'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tenant.name')
                    ->label(__('platform.workspace')),
                TextColumn::make('subscription_status')
                    ->label(__('platform.status'))
                    ->badge()
                    ->state(fn (User $record): string => $record->subscription()?->status()->label() ?? __('platform.no_subscription'))
                    ->color(fn (User $record): string => $record->subscription()?->status()->color() ?? 'gray'),
                TextColumn::make('ends_at')
                    ->label(__('platform.ends_at'))
                    ->state(fn (User $record): ?string => $record->subscription()?->ends_at?->toDateTimeString()),
                TextColumn::make('students_count')
                    ->label(__('platform.students'))
                    ->state(fn (User $record): int => (int) $record->tenant?->getAttribute('students_count')),
            ])
            ->filters([
                SelectFilter::make('subscription_status')
                    ->label(__('platform.subscription_status'))
                    ->options([
                        SubscriptionStatus::Trial->value => SubscriptionStatus::Trial->label(),
                        SubscriptionStatus::Active->value => SubscriptionStatus::Active->label(),
                        SubscriptionStatus::Expired->value => SubscriptionStatus::Expired->label(),
                        SubscriptionStatus::Suspended->value => SubscriptionStatus::Suspended->label(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $status = $data['value'] ?? null;

                        if (! is_string($status) || $status === '') {
                            return $query;
                        }

                        return $query->whereHas('tenant', function (Builder $tenantQuery) use ($status): void {
                            $tenantQuery->whereIn('tenants.id', self::subscriptionsForStatus($status)->select('tenant_id'));
                        });
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                RecordPaymentAction::make(),
                ExtendSubscriptionAction::make(),
                SuspendSubscriptionAction::make(),
                ReactivateSubscriptionAction::make(),
            ]);
    }

    /**
     * Subscriptions matching the derived status, mirroring the rules used by
     * Subscription::status().
     *
     * @return Builder<Subscription>
     */
    private static function subscriptionsForStatus(string $status): Builder
    {
        $query = Subscription::query();

        return match ($status) {
            SubscriptionStatus::Trial->value => $query->trial(),
            SubscriptionStatus::Active->value => $query->active(),
            SubscriptionStatus::Expired->value => $query->expired(),
            SubscriptionStatus::Suspended->value => $query->suspended(),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
