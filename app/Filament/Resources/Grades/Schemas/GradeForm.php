<?php

namespace App\Filament\Resources\Grades\Schemas;

use App\Models\Grade;
use App\Tenancy\TenantContext;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GradeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_level_id')
                    ->label(__('app.fields.academic_level'))
                    ->relationship('academicLevel', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                TextInput::make('name')
                    ->label(__('app.fields.grade_name'))
                    ->required()
                    ->maxLength(255)
                    ->scopedUnique(
                        model: Grade::class,
                        ignoreRecord: true,
                        modifyQueryUsing: function ($query, $get): mixed {
                            $tenant = app(TenantContext::class)->current();
                            $levelId = $get('academic_level_id');

                            if ($tenant === null) {
                                return $query->whereRaw('1 = 0');
                            }

                            $query->where('tenant_id', $tenant->getKey());

                            return $levelId === null
                                ? $query->whereRaw('1 = 0')
                                : $query->where('academic_level_id', $levelId);
                        },
                    ),
            ]);
    }
}
