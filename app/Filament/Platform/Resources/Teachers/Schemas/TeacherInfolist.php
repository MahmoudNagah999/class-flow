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
                Section::make('Teacher')
                    ->schema([
                        TextEntry::make('name')
                            ->label('Name'),
                        TextEntry::make('email')
                            ->label('Email'),
                        TextEntry::make('tenant.name')
                            ->label('Workspace'),
                    ])
                    ->columns(3),
                Section::make('Subscription')
                    ->schema([
                        TextEntry::make('subscription_status')
                            ->label('Status')
                            ->badge()
                            ->state(fn (User $record): string => $record->subscription()?->status()->label() ?? 'No subscription')
                            ->color(fn (User $record): string => $record->subscription()?->status()->color() ?? 'gray'),
                        TextEntry::make('plan')
                            ->label('Plan')
                            ->state(fn (User $record): string => $record->subscription()?->plan->name ?? 'Trial'),
                        TextEntry::make('starts_at')
                            ->label('Starts at')
                            ->state(fn (User $record): ?string => $record->subscription()?->starts_at->toDateTimeString()),
                        TextEntry::make('ends_at')
                            ->label('Ends at')
                            ->state(fn (User $record): ?string => $record->subscription()?->ends_at?->toDateTimeString()),
                        TextEntry::make('suspended_at')
                            ->label('Suspended at')
                            ->state(fn (User $record): ?string => $record->subscription()?->suspended_at?->toDateTimeString())
                            ->placeholder('Not suspended'),
                        TextEntry::make('students_count')
                            ->label('Students')
                            ->state(fn (User $record): int => $record->tenant?->studentsCount() ?? 0),
                    ])
                    ->columns(3),
            ]);
    }
}
