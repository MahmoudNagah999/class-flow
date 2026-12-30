<?php

namespace App\Filament\Platform\Resources\Grades;

use App\Filament\Platform\Resources\Grades\Pages\CreateGrade;
use App\Filament\Platform\Resources\Grades\Pages\EditGrade;
use App\Filament\Platform\Resources\Grades\Pages\ListGrades;
use App\Filament\Platform\Resources\Grades\Schemas\GradeForm;
use App\Filament\Platform\Resources\Grades\Tables\GradesTable;
use App\Models\Grade;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GradeResource extends Resource
{
    protected static ?string $model = Grade::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNumberedList;

    protected static ?int $navigationSort = 40;

    public static function getModelLabel(): string
    {
        return __('app.models.grade.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('app.models.grade.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return GradeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GradesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGrades::route('/'),
            'create' => CreateGrade::route('/create'),
            'edit' => EditGrade::route('/{record}/edit'),
        ];
    }
}
