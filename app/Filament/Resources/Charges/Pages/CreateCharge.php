<?php

namespace App\Filament\Resources\Charges\Pages;

use App\Actions\CreateMonthlyCharge;
use App\Filament\Resources\Charges\ChargeResource;
use App\Models\Student;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCharge extends CreateRecord
{
    protected static string $resource = ChargeResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $student = Student::query()->findOrFail($data['student_id']);

        return app(CreateMonthlyCharge::class)->handle(
            $student,
            $data['amount'],
            $data['billing_period'],
            $data['due_date'] ?? null,
            $data['description'] ?? null,
        );
    }
}
