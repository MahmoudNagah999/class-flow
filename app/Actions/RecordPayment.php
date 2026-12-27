<?php

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Student;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordPayment
{
    public function handle(
        Student $student,
        int|float|string $amount,
        PaymentMethod|string $paymentMethod = PaymentMethod::Cash,
        ?string $receivedAt = null,
        ?string $reference = null,
        ?string $notes = null,
        PaymentStatus|string $status = PaymentStatus::Valid,
    ): Payment {
        $tenant = app(TenantContext::class)->current();

        if ($tenant === null || (string) $student->tenant_id !== (string) $tenant->getKey()) {
            throw new AuthorizationException(__('app.messages.errors.student_tenant'));
        }

        if ((float) $amount <= 0) {
            throw new InvalidArgumentException(__('app.messages.errors.payment_amount_positive'));
        }

        $paymentMethod = $paymentMethod instanceof PaymentMethod
            ? $paymentMethod
            : PaymentMethod::tryFrom((string) $paymentMethod);

        if ($paymentMethod === null) {
            throw new InvalidArgumentException(__('app.messages.validation.invalid_payment_method'));
        }

        $status = $status instanceof PaymentStatus
            ? $status
            : PaymentStatus::tryFrom((string) $status);

        if ($status === null) {
            throw new InvalidArgumentException(__('app.messages.validation.invalid_payment_status'));
        }

        return DB::transaction(fn (): Payment => Payment::query()->create([
            'student_id' => $student->getKey(),
            'payment_method' => $paymentMethod,
            'status' => $status,
            'amount' => $amount,
            'received_at' => $receivedAt ?? now(),
            'reference' => $reference,
            'notes' => $notes,
        ]));
    }

    public function execute(
        Student $student,
        int|float|string $amount,
        PaymentMethod|string $paymentMethod = PaymentMethod::Cash,
        ?string $receivedAt = null,
        ?string $reference = null,
        ?string $notes = null,
        PaymentStatus|string $status = PaymentStatus::Valid,
    ): Payment {
        return $this->handle($student, $amount, $paymentMethod, $receivedAt, $reference, $notes, $status);
    }

    public function __invoke(
        Student $student,
        int|float|string $amount,
        PaymentMethod|string $paymentMethod = PaymentMethod::Cash,
        ?string $receivedAt = null,
        ?string $reference = null,
        ?string $notes = null,
        PaymentStatus|string $status = PaymentStatus::Valid,
    ): Payment {
        return $this->handle($student, $amount, $paymentMethod, $receivedAt, $reference, $notes, $status);
    }
}
