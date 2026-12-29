<?php

namespace App\Filament\Resources\TeachingGroups\Schemas;

use App\Enums\BillingType;
use App\Enums\GroupType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
