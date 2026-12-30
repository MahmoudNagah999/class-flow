<?php

namespace App\Filament\Platform\Resources\Subjects;

use App\Filament\Platform\Resources\Subjects\Pages\CreateSubject;
use App\Filament\Platform\Resources\Subjects\Pages\EditSubject;
use App\Filament\Platform\Resources\Subjects\Pages\ListSubjects;
use App\Filament\Platform\Resources\Subjects\Schemas\SubjectForm;
use App\Filament\Platform\Resources\Subjects\Tables\SubjectsTable;
use App\Models\Subject;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SubjectResource extends Resource
{
    protected static ?string $model = Subject::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 50;

    public static function getModelLabel(): string
    {
        return __('app.models.subject.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('app.models.subject.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return SubjectForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubjectsTable::configure($table);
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
            'index' => ListSubjects::route('/'),
            'create' => CreateSubject::route('/create'),
            'edit' => EditSubject::route('/{record}/edit'),
        ];
    }
}
