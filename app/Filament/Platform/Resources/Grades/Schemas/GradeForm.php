<?php

namespace App\Filament\Platform\Resources\Grades\Schemas;

use App\Models\Grade;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class GradeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_level_id')
                    ->label(__('app.fields.academic_level'))
                    ->relationship(
                        'academicLevel',
                        app()->getLocale() === 'ar' ? 'name_ar' : 'name_en',
                        fn (Builder $query): Builder => $query->orderBy('sort_order'),
                    )
                    ->required()
                    ->searchable()
                    ->preload(),
                TextInput::make('name_ar')
                    ->label(__('app.fields.grade_name_ar'))
                    ->required()
                    ->maxLength(255)
                    ->scopedUnique(
                        model: Grade::class,
                        column: 'name_ar',
                        ignoreRecord: true,
                        modifyQueryUsing: function ($query, $get): mixed {
                            $levelId = $get('academic_level_id');

                            return $query
                                ->where('academic_level_id', $levelId)
                                ->where('name_en', $get('name_en'));
                        },
                    ),
                TextInput::make('name_en')
                    ->label(__('app.fields.grade_name_en'))
                    ->required()
                    ->maxLength(255)
                    ->scopedUnique(
                        model: Grade::class,
                        column: 'name_en',
                        ignoreRecord: true,
                        modifyQueryUsing: function ($query, $get): mixed {
                            $levelId = $get('academic_level_id');

                            return $query
                                ->where('academic_level_id', $levelId)
                                ->where('name_ar', $get('name_ar'));
                        },
                    ),
                TextInput::make('sort_order')
                    ->label(__('app.fields.sort_order'))
                    ->required()
                    ->numeric()
                    ->integer()
                    ->minValue(1),
            ]);
    }
}
