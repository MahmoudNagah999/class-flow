<?php

namespace App\Filament\Platform\Resources\Teachers\RelationManagers;

use App\Enums\PaymentMethod;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Support\Currency;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptionPayments';

    protected static ?string $title = 'Payment history';

    /**
     * Payments belong to the workspace subscription rather than directly to the
     * teacher, so the relation is resolved through the tenant subscription.
     */
    public function getRelationship(): Relation|Builder
    {
        $ownerRecord = $this->getOwnerRecord();

        if (! $ownerRecord instanceof User) {
            return SubscriptionPayment::query()->whereRaw('1 = 0');
        }

        return $ownerRecord->subscription()?->payments() ?? SubscriptionPayment::query()->whereRaw('1 = 0');
    }

    /**
     * The history is only ever rendered inside the platform panel, which is
     * restricted to platform admins by the panel itself.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('paid_at')
                    ->label('Paid at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('plan.name')
                    ->label('Plan'),
                TextColumn::make('amount')
                    ->formatStateUsing(fn (mixed $state): ?string => Currency::format($state)),
                TextColumn::make('method')
                    ->badge()
                    ->formatStateUsing(fn (PaymentMethod $state): string => $state->label()),
                TextColumn::make('reference')
                    ->placeholder('—'),
                TextColumn::make('receipt_path')
                    ->label('Receipt')
                    ->formatStateUsing(fn (?string $state): string => $state === null ? 'No receipt' : 'Download')
                    ->url(fn (SubscriptionPayment $record): ?string => $record->receipt_path === null
                        ? null
                        : route('platform.receipts.download', $record)),
            ]);
    }
}
