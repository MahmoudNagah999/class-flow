<?php

namespace App\Filament\Platform\Resources\AcademicLevels\Schemas;

use App\Models\AcademicLevel;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AcademicLevelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name_ar')
                    ->label(__('app.fields.academic_level_name_ar'))
                    ->required()
                    ->maxLength(255)
                    ->scopedUnique(
                        model: AcademicLevel::class,
                        column: 'name_ar',
                        ignoreRecord: true,
                        modifyQueryUsing: fn ($query, $get): mixed => $query->where('name_en', $get('name_en')),
                    ),
                TextInput::make('name_en')
                    ->label(__('app.fields.academic_level_name_en'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('sort_order')
                    ->label(__('app.fields.sort_order'))
                    ->required()
                    ->numeric()
                    ->integer()
                    ->minValue(1),
            ]);
    }
}
