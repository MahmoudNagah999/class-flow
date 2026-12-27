<?php

namespace App\Filament\Resources\AcademicLevels\Schemas;

use App\Models\AcademicLevel;
use App\Tenancy\TenantContext;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AcademicLevelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('app.fields.academic_level_name'))
                    ->required()
                    ->maxLength(255)
                    ->scopedUnique(
                        model: AcademicLevel::class,
                        ignoreRecord: true,
                        modifyQueryUsing: function ($query): mixed {
                            $tenant = app(TenantContext::class)->current();

                            return $tenant === null
                                ? $query->whereRaw('1 = 0')
                                : $query->where('tenant_id', $tenant->getKey());
                        },
                    ),
            ]);
    }
}
