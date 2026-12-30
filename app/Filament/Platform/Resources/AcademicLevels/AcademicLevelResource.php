<?php

namespace App\Filament\Platform\Resources\AcademicLevels;

use App\Filament\Platform\Resources\AcademicLevels\Pages\CreateAcademicLevel;
use App\Filament\Platform\Resources\AcademicLevels\Pages\EditAcademicLevel;
use App\Filament\Platform\Resources\AcademicLevels\Pages\ListAcademicLevels;
use App\Filament\Platform\Resources\AcademicLevels\Schemas\AcademicLevelForm;
use App\Filament\Platform\Resources\AcademicLevels\Tables\AcademicLevelsTable;
use App\Models\AcademicLevel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AcademicLevelResource extends Resource
{
    protected static ?string $model = AcademicLevel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 30;

    public static function getModelLabel(): string
    {
        return __('app.models.academic_level.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('app.models.academic_level.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return AcademicLevelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AcademicLevelsTable::configure($table);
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
            'index' => ListAcademicLevels::route('/'),
            'create' => CreateAcademicLevel::route('/create'),
            'edit' => EditAcademicLevel::route('/{record}/edit'),
        ];
    }
}
