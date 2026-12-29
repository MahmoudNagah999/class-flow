<?php

namespace App\Filament\Platform\Resources\Subjects\Schemas;

use App\Models\Subject;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SubjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name_ar')
                    ->label(__('app.fields.subject_name_ar'))
                    ->required()
                    ->maxLength(255)
                    ->scopedUnique(
                        model: Subject::class,
                        column: 'name_ar',
                        ignoreRecord: true,
                        modifyQueryUsing: fn ($query, $get): mixed => $query->where('name_en', $get('name_en')),
                    ),
                TextInput::make('name_en')
                    ->label(__('app.fields.subject_name_en'))
                    ->required()
                    ->maxLength(255)
                    ->scopedUnique(
                        model: Subject::class,
                        column: 'name_en',
                        ignoreRecord: true,
                        modifyQueryUsing: fn ($query, $get): mixed => $query->where('name_ar', $get('name_ar')),
                    ),
            ]);
    }
}
