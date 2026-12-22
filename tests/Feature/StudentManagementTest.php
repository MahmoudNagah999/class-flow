<?php

use App\Enums\StudentStatus;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('creates and scopes student records to the current tenant', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $context = app(TenantContext::class);
    $context->setCurrent($user->tenant);

    $student = Student::query()->create([
        'student_code' => 'STU-001',
        'name' => 'Mona Ali',
        'email' => 'mona@example.com',
        'phone' => '01000000000',
        'status' => StudentStatus::Active,
        'parent_name' => 'Hassan Ali',
    ]);

    expect(Student::query()->count())->toBe(1)
        ->and($student->tenant_id)->toBe($user->tenant->getKey());

    $context->setCurrent($otherUser->tenant);

    expect(Student::query()->count())->toBe(0)
        ->and(fn () => $student->update(['phone' => '01111111111']))
        ->toThrow(AuthorizationException::class);
});

it('preserves student history when a student leaves', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::query()->create([
        'name' => 'Sara Mahmoud',
        'status' => StudentStatus::Left,
        'left_at' => now(),
    ]);

    expect(Student::query()->find($student->getKey()))->not->toBeNull()
        ->and($student->fresh()->status)->toBe(StudentStatus::Left)
        ->and($student->fresh()->left_at)->not->toBeNull();
});

it('soft deletes a student while retaining its record', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::query()->create([
        'name' => 'Omar Samir',
        'status' => StudentStatus::Active,
    ]);

    $student->delete();

    expect(Student::query()->find($student->getKey()))->toBeNull()
        ->and(Student::withTrashed()->find($student->getKey()))->not->toBeNull();
});

it('casts student status to its enum', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create(['status' => StudentStatus::Transferred]);

    expect($student->fresh()->status)->toBe(StudentStatus::Transferred);
});

it('casts the student date of birth to a date', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create(['date_of_birth' => '2008-04-15']);

    expect($student->date_of_birth)
        ->toBeInstanceOf(Carbon::class)
        ->and($student->date_of_birth->toDateString())->toBe('2008-04-15');
});

it('casts the student left date to a datetime', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create(['left_at' => '2026-12-21 12:34:56']);

    expect($student->left_at)
        ->toBeInstanceOf(Carbon::class)
        ->and($student->left_at->toDateTimeString())->toBe('2026-12-21 12:34:56');
});

it('provides the student tenant and related enrollments charges and payments', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()->for($student)->create();
    $charge = Charge::factory()->for($student)->create();
    $payment = Payment::factory()->for($student)->create();

    expect($student->tenant->is($user->tenant))->toBeTrue()
        ->and($student->enrollments->modelKeys())->toBe([$enrollment->getKey()])
        ->and($student->charges->modelKeys())->toBe([$charge->getKey()])
        ->and($student->payments->modelKeys())->toBe([$payment->getKey()]);
});
