<?php

namespace App\Filament\Resources\TeachingGroups\Schemas;

use App\Enums\BillingType;
use App\Enums\GroupType;
use App\Enums\StudentStatus;
use App\Filament\Resources\Students\Schemas\StudentForm;
use App\Models\Student;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class TeachingGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('app.fields.name'))
                    ->required()
                    ->maxLength(255),
                Select::make('subject_id')
                    ->label(__('app.fields.subject'))
                    ->relationship(
                        'subject',
                        app()->getLocale() === 'ar' ? 'name_ar' : 'name_en',
                        fn (Builder $query): Builder => $query->orderBy(
                            app()->getLocale() === 'ar' ? 'name_ar' : 'name_en',
                        ),
                    )
                    ->searchable()
                    ->preload(),
                Select::make('grade_id')
                    ->label(__('app.fields.grade'))
                    ->relationship(
                        'grade',
                        app()->getLocale() === 'ar' ? 'name_ar' : 'name_en',
                        fn (Builder $query): Builder => $query->orderBy('sort_order'),
                    ),
                Select::make('group_type')
                    ->label(__('app.fields.group_type'))
                    ->required()
                    ->default(GroupType::Group->value)
                    ->options([
                        GroupType::Group->value => GroupType::Group->label(),
                        GroupType::Individual->value => GroupType::Individual->label(),
                    ]),
                StudentForm::configureCreateOption(
                    Select::make('students')
                        ->label(__('app.fields.students'))
                        ->multiple()
                        ->searchable()
                        ->visibleOn('create')
                        ->getSearchResultsUsing(fn (string $search): array => StudentForm::searchActiveStudentOptions($search))
                        ->getOptionLabelUsing(fn (mixed $value): ?string => StudentForm::activeStudentOptionLabel($value))
                        ->getOptionLabelsUsing(fn (array $values): array => StudentForm::activeStudentOptionLabels($values))
                        ->rules([
                            fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                $studentIds = array_values(array_filter(
                                    (array) $value,
                                    static fn (mixed $id): bool => filled($id),
                                ));

                                if (
                                    $get('group_type') === GroupType::Individual->value
                                    && count($studentIds) > 1
                                ) {
                                    $fail(__('app.messages.validation.individual_group_single_student'));

                                    return;
                                }

                                if ($studentIds === []) {
                                    return;
                                }

                                $activeStudentCount = Student::query()
                                    ->whereKey($studentIds)
                                    ->where('status', StudentStatus::Active)
                                    ->count();

                                if ($activeStudentCount !== count(array_unique($studentIds))) {
                                    $fail(__('app.messages.validation.select_active_student'));
                                }
                            },
                        ]),
                ),
                Select::make('default_billing_type')
                    ->label(__('app.fields.default_billing_type'))
                    ->required()
                    ->default(BillingType::PerSession->value)
                    ->options([
                        BillingType::PerSession->value => BillingType::PerSession->label(),
                        BillingType::Monthly->value => BillingType::Monthly->label(),
                    ]),
                TextInput::make('default_price')
                    ->label(__('app.fields.default_price'))
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->prefix('$'),
                Select::make('status')
                    ->label(__('app.fields.status'))
                    ->required()
                    ->default('active')
                    ->options([
                        'active' => __('app.options.teaching_group_status.active'),
                        'inactive' => __('app.options.teaching_group_status.inactive'),
                    ]),
            ]);
    }
}
