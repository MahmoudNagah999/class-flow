<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Actions\RecordPayment;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Student;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePayment extends CreateRecord
{
    protected static string $resource = PaymentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $student = Student::query()->findOrFail($data['student_id']);

        return app(RecordPayment::class)->handle(
            student: $student,
            amount: $data['amount'],
            paymentMethod: $data['payment_method'] ?? PaymentMethod::Cash,
            receivedAt: $data['received_at'] ?? null,
            reference: $data['reference'] ?? null,
            notes: $data['notes'] ?? null,
        );
    }
}
