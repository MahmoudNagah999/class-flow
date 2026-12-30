<?php

namespace App\Filament\Platform\Resources\Teachers;

use App\Filament\Platform\Resources\Teachers\Pages\ListTeachers;
use App\Filament\Platform\Resources\Teachers\Pages\ViewTeacher;
use App\Filament\Platform\Resources\Teachers\RelationManagers\PaymentsRelationManager;
use App\Filament\Platform\Resources\Teachers\Schemas\TeacherInfolist;
use App\Filament\Platform\Resources\Teachers\Tables\TeachersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Teachers are managed read-only: no create, edit or delete is exposed.
 *
 * Subscription changes go through the App\Actions service classes inside a
 * locked transaction, so a repeated submit cannot extend the same period twice,
 * and Filament disables the modal submit button while a request is in flight.
 */
class TeacherResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'teachers';

    public static function getModelLabel(): string
    {
        return __('platform.teacher');
    }

    public static function getPluralModelLabel(): string
    {
        return __('platform.teachers');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /**
     * Only users with a workspace are teachers; platform admins have none.
     *
     * The workspace is loaded with its subscription, its plan and the number of
     * students so the list never issues a query per row.
     *
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<User> $query */
        $query = parent::getEloquentQuery();

        return $query
            ->whereHas('tenants')
            ->with([
                'tenant' => function (Relation $relation): void {
                    $relation->getQuery()
                        ->withCount('students')
                        ->with('subscription.plan');
                },
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TeacherInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TeachersTable::configure($table);
    }

    /**
     * @return array<int, class-string>
     */
    public static function getRelations(): array
    {
        return [
            PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeachers::route('/'),
            'view' => ViewTeacher::route('/{record}'),
        ];
    }
}
