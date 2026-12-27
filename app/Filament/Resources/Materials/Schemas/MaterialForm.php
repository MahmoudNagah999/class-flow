<?php

namespace App\Filament\Resources\Materials\Schemas;

use App\Enums\MaterialType;
use App\Models\Session;
use App\Tenancy\TenantContext;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class MaterialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label(__('app.fields.title'))
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label(__('app.fields.description'))
                    ->columnSpanFull(),
                Select::make('type')
                    ->label(__('app.fields.type'))
                    ->required()
                    ->live()
                    ->default(MaterialType::Link->value)
                    ->options([
                        MaterialType::File->value => MaterialType::File->label(),
                        MaterialType::Link->value => MaterialType::Link->label(),
                    ]),
                FileUpload::make('file_path')
                    ->label(__('app.fields.file'))
                    ->disk('materials')
                    ->directory(function (): string {
                        $tenant = app(TenantContext::class)->current();

                        return $tenant === null ? 'invalid' : 'tenants/'.$tenant->getKey();
                    })
                    ->visibility('private')
                    ->acceptedFileTypes([
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/plain',
                        'image/jpeg',
                        'image/png',
                    ])
                    ->maxSize(20480)
                    ->required()
                    ->visible(fn ($get): bool => $get('type') === MaterialType::File->value),
                TextInput::make('external_url')
                    ->label(__('app.fields.external_url'))
                    ->url()
                    ->required()
                    ->visible(fn ($get): bool => $get('type') === MaterialType::Link->value),
                Select::make('teachingGroups')
                    ->label(__('app.fields.teaching_groups'))
                    ->multiple()
                    ->relationship(
                        name: 'teachingGroups',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->where(
                            'teaching_groups.tenant_id',
                            app(TenantContext::class)->current()?->getKey(),
                        ),
                    )
                    ->pivotData(fn (): array => [
                        'tenant_id' => app(TenantContext::class)->current()?->getKey(),
                    ])
                    ->preload(),
                Select::make('sessions')
                    ->label(__('app.fields.sessions'))
                    ->multiple()
                    ->relationship(
                        name: 'sessions',
                        titleAttribute: 'starts_at',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->where(
                            'class_sessions.tenant_id',
                            app(TenantContext::class)->current()?->getKey(),
                        ),
                    )
                    ->getOptionLabelFromRecordUsing(fn (Session $record): string => $record->starts_at
                        ->timezone(app(TenantContext::class)->timezone())
                        ->translatedFormat('M j, Y g:i A'))
                    ->pivotData(fn (): array => [
                        'tenant_id' => app(TenantContext::class)->current()?->getKey(),
                    ])
                    ->preload(),
                Toggle::make('is_archived')
                    ->label(__('app.fields.is_archived')),
            ]);
    }
}
