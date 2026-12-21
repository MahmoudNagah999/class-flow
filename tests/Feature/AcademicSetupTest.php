<?php

use App\Models\AcademicLevel;
use App\Models\Grade;
use App\Models\Subject;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('manages subject names uniquely within one tenant', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    Subject::query()->create(['name' => 'Mathematics']);

    expect(Subject::query()->count())->toBe(1)
        ->and(fn () => Subject::query()->create(['name' => 'Mathematics']))
        ->toThrow(QueryException::class);
});

it('scopes academic levels and grades to the current tenant', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $context = app(TenantContext::class);
    $context->setCurrent($user->tenant);

    $level = AcademicLevel::query()->create(['name' => 'Secondary']);
    $grade = Grade::query()->create([
        'academic_level_id' => $level->getKey(),
        'name' => 'Grade 10',
    ]);

    expect(AcademicLevel::query()->count())->toBe(1)
        ->and(Grade::query()->count())->toBe(1);

    $context->setCurrent($otherUser->tenant);

    expect(AcademicLevel::query()->count())->toBe(0)
        ->and(Grade::query()->count())->toBe(0)
        ->and(fn () => $grade->update(['name' => 'Changed']))
        ->toThrow(AuthorizationException::class);
});

it('prevents duplicate grades within the same tenant and level', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $level = AcademicLevel::query()->create(['name' => 'Primary']);
    Grade::query()->create([
        'academic_level_id' => $level->getKey(),
        'name' => 'Grade 1',
    ]);

    expect(fn () => Grade::query()->create([
        'academic_level_id' => $level->getKey(),
        'name' => 'Grade 1',
    ]))->toThrow(QueryException::class);
});

it('prevents a grade from linking to another tenant academic level', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $context = app(TenantContext::class);
    $context->setCurrent($otherUser->tenant);
    $otherLevel = AcademicLevel::query()->create(['name' => 'Secondary']);

    $context->setCurrent($user->tenant);

    expect(fn () => Grade::query()->create([
        'academic_level_id' => $otherLevel->getKey(),
        'name' => 'Grade 10',
    ]))->toThrow(AuthorizationException::class);
});
