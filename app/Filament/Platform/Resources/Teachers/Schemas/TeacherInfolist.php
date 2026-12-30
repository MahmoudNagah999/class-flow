<?php

namespace App\Filament\Platform\Resources\Teachers\Schemas;

use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * The platform view of a teacher never shows student names or student data.
 * Only the number of students in the workspace is exposed.
 */
class TeacherInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('platform.teacher'))
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('platform.name')),
                        TextEntry::make('email')
                            ->label(__('platform.email')),
                        TextEntry::make('tenant.name')
                            ->label(__('platform.workspace')),
                    ])
                    ->columns(3),
                Section::make(__('platform.subscription'))
                    ->schema([
                        TextEntry::make('subscription_status')
                            ->label(__('platform.status'))
                            ->badge()
                            ->state(fn (User $record): string => $record->subscription()?->status()->label() ?? __('platform.no_subscription'))
                            ->color(fn (User $record): string => $record->subscription()?->status()->color() ?? 'gray'),
                        TextEntry::make('plan')
                            ->label(__('platform.plan'))
                            ->state(fn (User $record): string => $record->subscription()?->plan->display_name ?? __('platform.trial')),
                        TextEntry::make('starts_at')
                            ->label(__('platform.starts_at'))
                            ->state(fn (User $record): ?string => $record->subscription()?->starts_at->toDateTimeString()),
                        TextEntry::make('ends_at')
                            ->label(__('platform.ends_at'))
                            ->state(fn (User $record): ?string => $record->subscription()?->ends_at?->toDateTimeString()),
                        TextEntry::make('suspended_at')
                            ->label(__('platform.suspended_at'))
                            ->state(fn (User $record): ?string => $record->subscription()?->suspended_at?->toDateTimeString())
                            ->placeholder(__('platform.not_suspended')),
                        TextEntry::make('students_count')
                            ->label(__('platform.students'))
                            ->state(fn (User $record): int => $record->tenant?->studentsCount() ?? 0),
                    ])
                    ->columns(3),
            ]);
    }
}
