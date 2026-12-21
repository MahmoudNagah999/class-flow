<?php

use App\Models\Student;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates and scopes student records to the current tenant', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $context = app(TenantContext::class);
    $context->setCurrent($user->tenant);

    $student = Student::query()->create([
        'student_code' => 'STU-001',
        'first_name' => 'Mona',
        'last_name' => 'Ali',
        'email' => 'mona@example.com',
        'phone' => '01000000000',
        'status' => 'active',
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
        'first_name' => 'Sara',
        'last_name' => 'Mahmoud',
        'status' => 'left',
        'left_at' => now(),
    ]);

    expect(Student::query()->find($student->getKey()))->not->toBeNull()
        ->and($student->fresh()->status)->toBe('left')
        ->and($student->fresh()->left_at)->not->toBeNull();
});

it('soft deletes a student while retaining its record', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::query()->create([
        'first_name' => 'Omar',
        'last_name' => 'Samir',
        'status' => 'active',
    ]);

    $student->delete();

    expect(Student::query()->find($student->getKey()))->toBeNull()
        ->and(Student::withTrashed()->find($student->getKey()))->not->toBeNull();
});
