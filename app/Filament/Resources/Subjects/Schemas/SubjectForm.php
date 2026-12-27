<?php

namespace App\Filament\Resources\Subjects\Schemas;

use App\Models\Subject;
use App\Tenancy\TenantContext;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SubjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('app.fields.subject_name'))
                    ->required()
                    ->maxLength(255)
                    ->scopedUnique(
                        model: Subject::class,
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
