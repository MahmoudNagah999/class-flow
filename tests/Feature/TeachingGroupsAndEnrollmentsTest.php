<?php

use App\Actions\CancelEnrollment;
use App\Actions\EnrollStudent;
use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

it('supports group and individual teaching groups in the tenant', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $group = TeachingGroup::query()->create([
        'name' => 'Mathematics A',
        'group_type' => 'group',
        'default_billing_type' => 'monthly',
        'default_price' => 400,
        'status' => 'active',
    ]);

    $individual = TeachingGroup::query()->create([
        'name' => 'Private English',
        'group_type' => 'individual',
        'default_billing_type' => 'per_session',
        'default_price' => 150,
        'status' => 'active',
    ]);

    expect($group->group_type->value)->toBe('group')
        ->and($individual->group_type->value)->toBe('individual')
        ->and($group->tenant_id)->toBe($user->tenant->getKey())
        ->and(TeachingGroup::query()->count())->toBe(2);
});

it('allows a student to enroll in multiple groups with own agreed terms', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::query()->create([
        'first_name' => 'Laila',
        'last_name' => 'Hassan',
        'status' => 'active',
    ]);
    $groupOne = TeachingGroup::query()->create([
        'name' => 'Science A',
        'group_type' => 'group',
        'default_billing_type' => 'monthly',
        'default_price' => 300,
    ]);
    $groupTwo = TeachingGroup::query()->create([
        'name' => 'Science B',
        'group_type' => 'group',
        'default_billing_type' => 'per_session',
        'default_price' => 80,
    ]);

    $first = app(EnrollStudent::class)->handle(
        $student,
        $groupOne,
        'monthly',
        275,
    );
    $second = app(EnrollStudent::class)->handle(
        $student,
        $groupTwo,
        'per_session',
        90,
    );

    expect($student->enrollments()->count())->toBe(2)
        ->and((string) $first->agreed_price)->toBe('275.00')
        ->and((string) $second->agreed_price)->toBe('90.00')
        ->and($first->billing_type->value)->toBe('monthly')
        ->and($second->billing_type->value)->toBe('per_session');
});

it('prevents duplicate active enrollment and preserves cancellation history', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::query()->create([
        'first_name' => 'Nour',
        'last_name' => 'Samir',
        'status' => 'active',
    ]);
    $group = TeachingGroup::query()->create([
        'name' => 'English A',
        'group_type' => 'group',
        'default_billing_type' => 'monthly',
        'default_price' => 250,
    ]);

    $enrollment = app(EnrollStudent::class)->handle($student, $group);

    expect(fn () => app(EnrollStudent::class)->handle($student, $group))
        ->toThrow(InvalidArgumentException::class);

    app(CancelEnrollment::class)->handle($enrollment);

    expect(Enrollment::query()->find($enrollment->getKey())->status)->toBe(EnrollmentStatus::Cancelled)
        ->and($enrollment->fresh()->cancelled_at)->not->toBeNull();
});

it('rejects cross tenant teaching group and enrollment relationships', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $context = app(TenantContext::class);
    $context->setCurrent($user->tenant);

    $student = Student::query()->create([
        'first_name' => 'Omar',
        'last_name' => 'Adel',
        'status' => 'active',
    ]);

    $context->setCurrent($otherUser->tenant);
    $otherGroup = TeachingGroup::query()->create([
        'name' => 'Physics',
        'group_type' => 'group',
        'default_billing_type' => 'monthly',
        'default_price' => 350,
    ]);

    $context->setCurrent($user->tenant);

    expect(fn () => app(EnrollStudent::class)->handle($student, $otherGroup))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => TeachingGroup::query()->create([
            'name' => 'Invalid Subject',
            'subject_id' => null,
            'group_type' => 'group',
            'default_billing_type' => 'monthly',
            'default_price' => 100,
        ]))->not->toThrow(AuthorizationException::class);
});
