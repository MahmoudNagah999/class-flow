<?php

namespace App\Filament\Resources\TeachingGroups\Schemas;

use App\Enums\BillingType;
use App\Enums\GroupType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TeachingGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Select::make('subject_id')
                    ->label('Subject')
                    ->relationship('subject', 'name'),
                Select::make('grade_id')
                    ->label('Grade')
                    ->relationship('grade', 'name'),
                Select::make('group_type')
                    ->required()
                    ->default(GroupType::Group->value)
                    ->options([
                        GroupType::Group->value => 'Group',
                        GroupType::Individual->value => 'Individual',
                    ]),
                Select::make('default_billing_type')
                    ->required()
                    ->default(BillingType::PerSession->value)
                    ->options([
                        BillingType::PerSession->value => 'Per session',
                        BillingType::Monthly->value => 'Monthly',
                    ]),
                TextInput::make('default_price')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->prefix('$'),
                Select::make('status')
                    ->required()
                    ->default('active')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ]),
            ]);
    }
}
