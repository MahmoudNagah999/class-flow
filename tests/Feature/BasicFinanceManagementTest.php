<?php

use App\Actions\CreateMonthlyCharge;
use App\Actions\CreatePerSessionCharge;
use App\Actions\RecordPayment;
use App\Enums\ChargeStatus;
use App\Enums\PaymentStatus;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Session;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates monthly charges and records payments against a student', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::query()->create([
        'first_name' => 'Mona',
        'last_name' => 'Samir',
        'status' => 'active',
    ]);

    $charge = app(CreateMonthlyCharge::class)->handle(
        $student,
        500,
        '2026-12',
        '2026-12-31',
    );
    $payment = app(RecordPayment::class)->handle($student, 200, 'cash', '2026-12-21');

    expect($charge->amount)->toBe('500.00')
        ->and($charge->billing_period)->toBe('2026-12')
        ->and($payment->amount)->toBe('200.00')
        ->and($student->financialSummary())->toBe([
            'total_charges' => '500.00',
            'total_payments' => '200.00',
            'outstanding_balance' => '300.00',
        ]);
});

it('creates one per-session charge for chargeable attendance', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $group = TeachingGroup::query()->create([
        'name' => 'Physics',
        'default_billing_type' => 'per_session',
        'default_price' => 175,
    ]);
    $student = Student::query()->create([
        'first_name' => 'Omar',
        'last_name' => 'Hassan',
        'status' => 'active',
    ]);
    $enrollment = Enrollment::query()->create([
        'student_id' => $student->getKey(),
        'teaching_group_id' => $group->getKey(),
        'billing_type' => 'per_session',
        'agreed_price' => 175,
        'status' => 'active',
    ]);
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
        'status' => 'scheduled',
    ]);
    $attendance = Attendance::query()->create([
        'session_id' => $session->getKey(),
        'enrollment_id' => $enrollment->getKey(),
        'status' => 'present',
        'chargeable' => true,
    ]);

    $charge = app(CreatePerSessionCharge::class)->handle($attendance);
    $duplicate = app(CreatePerSessionCharge::class)->handle($attendance);

    expect($charge)->toBeInstanceOf(Charge::class)
        ->and($duplicate->getKey())->toBe($charge->getKey())
        ->and(Charge::query()->count())->toBe(1)
        ->and($charge->amount)->toBe('175.00');
});

it('excludes cancelled and void charges and payments from balances', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::query()->create([
        'first_name' => 'Laila',
        'last_name' => 'Fathy',
        'status' => 'active',
    ]);

    Charge::query()->create([
        'student_id' => $student->getKey(),
        'charge_type' => 'monthly',
        'status' => ChargeStatus::Valid,
        'amount' => 300,
        'billing_period' => '2026-12',
    ]);
    Charge::query()->create([
        'student_id' => $student->getKey(),
        'charge_type' => 'monthly',
        'status' => 'cancelled',
        'amount' => 100,
        'billing_period' => '2026-12',
    ]);
    Charge::query()->create([
        'student_id' => $student->getKey(),
        'charge_type' => 'monthly',
        'status' => 'void',
        'amount' => 50,
        'billing_period' => '2026-12',
    ]);
    app(RecordPayment::class)->handle($student, 100);
    Payment::query()->create([
        'student_id' => $student->getKey(),
        'payment_method' => 'cash',
        'status' => PaymentStatus::Void,
        'amount' => 500,
    ]);

    expect($student->totalValidCharges())->toBe('300.00')
        ->and($student->totalValidPayments())->toBe('100.00')
        ->and($student->outstandingBalance())->toBe('200.00');
});

it('does not create a per-session charge for non-chargeable attendance', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $group = TeachingGroup::query()->create([
        'name' => 'French',
        'default_billing_type' => 'per_session',
        'default_price' => 120,
    ]);
    $student = Student::query()->create([
        'first_name' => 'Nadia',
        'last_name' => 'Saeed',
        'status' => 'active',
    ]);
    $enrollment = Enrollment::query()->create([
        'student_id' => $student->getKey(),
        'teaching_group_id' => $group->getKey(),
        'billing_type' => 'per_session',
        'agreed_price' => 120,
        'status' => 'active',
    ]);
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-22 16:00:00',
        'status' => 'scheduled',
    ]);
    $attendance = Attendance::query()->create([
        'session_id' => $session->getKey(),
        'enrollment_id' => $enrollment->getKey(),
        'status' => 'absent',
        'chargeable' => false,
    ]);

    expect(app(CreatePerSessionCharge::class)->handle($attendance))->toBeNull()
        ->and(Charge::query()->count())->toBe(0);
});
