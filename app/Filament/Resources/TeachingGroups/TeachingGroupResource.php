<?php

namespace App\Filament\Resources\TeachingGroups;

use App\Filament\Resources\TeachingGroups\Pages\CreateTeachingGroup;
use App\Filament\Resources\TeachingGroups\Pages\EditTeachingGroup;
use App\Filament\Resources\TeachingGroups\Pages\ListTeachingGroups;
use App\Filament\Resources\TeachingGroups\Pages\ViewTeachingGroup;
use App\Filament\Resources\TeachingGroups\RelationManagers\EnrollmentsRelationManager;
use App\Filament\Resources\TeachingGroups\Schemas\TeachingGroupForm;
use App\Filament\Resources\TeachingGroups\Tables\TeachingGroupsTable;
use App\Models\TeachingGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TeachingGroupResource extends Resource
{
    protected static ?string $model = TeachingGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 20;

    public static function getModelLabel(): string
    {
        return __('app.models.teaching_group.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('app.models.teaching_group.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return TeachingGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TeachingGroupsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            EnrollmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeachingGroups::route('/'),
            'create' => CreateTeachingGroup::route('/create'),
            'view' => ViewTeachingGroup::route('/{record}'),
            'edit' => EditTeachingGroup::route('/{record}/edit'),
        ];
    }
}
