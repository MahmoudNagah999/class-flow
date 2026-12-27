<?php

namespace App\Filament\Resources\Sessions\Schemas;

use App\Enums\SessionStatus;
use App\Enums\SessionType;
use App\Models\Schedule;
use App\Models\Session;
use App\Tenancy\TenantContext;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class SessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('teaching_group_id')
                    ->label(__('app.fields.teaching_group'))
                    ->relationship('teachingGroup', 'name')
                    ->live()
                    ->afterStateUpdated(function (Set $set): void {
                        $set('schedule_id', null);
                        $set('original_session_id', null);
                    })
                    ->required(),
                Select::make('schedule_id')
                    ->label(__('app.fields.schedule'))
                    ->relationship(
                        name: 'schedule',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query, Get $get): Builder => $query
                            ->where('teaching_group_id', $get('teaching_group_id')),
                    )
                    ->getOptionLabelFromRecordUsing(fn (Schedule $record): string => sprintf(
                        '%s - %s %s',
                        filled($record->name) ? $record->name : __('app.messages.labels.unnamed_schedule'),
                        $record->starts_on->translatedFormat('M j, Y'),
                        $record->start_time,
                    )),
                Select::make('type')
                    ->label(__('app.fields.type'))
                    ->required()
                    ->default(SessionType::Regular->value)
                    ->options([
                        SessionType::Regular->value => SessionType::Regular->label(),
                        SessionType::Makeup->value => SessionType::Makeup->label(),
                        SessionType::Extra->value => SessionType::Extra->label(),
                    ])
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        if ($state !== SessionType::Makeup->value) {
                            $set('original_session_id', null);
                        }
                    }),
                Select::make('original_session_id')
                    ->label(__('app.fields.original_session'))
                    ->relationship(
                        name: 'originalSession',
                        titleAttribute: 'starts_at',
                        modifyQueryUsing: fn (Builder $query, Get $get): Builder => $query
                            ->where('teaching_group_id', $get('teaching_group_id')),
                    )
                    ->getOptionLabelFromRecordUsing(fn (Session $record): string => __('app.messages.labels.session_option', [
                        'date' => $record->starts_at
                            ->timezone(app(TenantContext::class)->timezone())
                            ->translatedFormat('M j, Y g:i A'),
                    ]))
                    ->visible(fn (Get $get): bool => $get('type') === SessionType::Makeup->value),
                DateTimePicker::make('starts_at')
                    ->label(__('app.fields.starts_at'))
                    ->timezone(fn (): ?string => app(TenantContext::class)->current()?->timezone)
                    ->seconds(false)
                    ->required(),
                DateTimePicker::make('ends_at')
                    ->label(__('app.fields.ends_at'))
                    ->timezone(fn (): ?string => app(TenantContext::class)->current()?->timezone)
                    ->seconds(false)
                    ->rules([self::sessionValidationRule('ends_at')]),
                Select::make('status')
                    ->label(__('app.fields.status'))
                    ->required()
                    ->default(SessionStatus::Scheduled->value)
                    ->options(fn (?Session $record): array => [
                        SessionStatus::Scheduled->value => SessionStatus::Scheduled->label(),
                        SessionStatus::Completed->value => SessionStatus::Completed->label(),
                        ...($record?->status === SessionStatus::Cancelled
                            ? [SessionStatus::Cancelled->value => SessionStatus::Cancelled->label()]
                            : []),
                    ])
                    ->rules(fn (?Session $record): array => [
                        Rule::in($record?->status === SessionStatus::Cancelled
                            ? [SessionStatus::Cancelled->value]
                            : [
                                SessionStatus::Scheduled->value,
                                SessionStatus::Completed->value,
                            ]),
                    ])
                    ->disabled(fn (?Session $record): bool => $record?->status === SessionStatus::Cancelled),
            ]);
    }

    private static function sessionValidationRule(string $field): Closure
    {
        return fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $field): void {
            $session = new Session([
                'starts_at' => $get('starts_at'),
                'ends_at' => $get('ends_at'),
            ]);
            $error = $session->validationErrors()[$field] ?? null;

            if ($error !== null) {
                $fail($error);
            }
        };
    }
}
