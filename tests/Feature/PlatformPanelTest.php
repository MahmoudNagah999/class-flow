<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(RefreshDatabase::class);

it('forbids teachers from accessing the platform panel', function (): void {
    /** @var TestCase $this */
    $teacher = User::factory()->create();

    $this->actingAs($teacher)
        ->get('/platform')
        ->assertForbidden();
});

it('restricts academic level, grade and subject management to platform admins', function (): void {
    /** @var TestCase $this */
    $teacher = User::factory()->create();
    $platformAdmin = User::factory()->platformAdmin()->create();

    foreach (['academic-levels', 'grades', 'subjects'] as $resource) {
        $this->actingAs($teacher)
            ->get("/app/{$resource}")
            ->assertNotFound();

        $this->actingAs($teacher)
            ->get("/platform/{$resource}")
            ->assertForbidden();

        $this->actingAs($platformAdmin)
            ->get("/platform/{$resource}")
            ->assertOk();
    }
});

it('allows platform admins to access the platform panel but not the app panel', function (): void {
    /** @var TestCase $this */
    $platformAdmin = User::factory()->platformAdmin()->create();

    $this->actingAs($platformAdmin)
        ->get('/platform')
        ->assertOk();

    $this->actingAs($platformAdmin)
        ->get('/app')
        ->assertForbidden();
});

it('does not create a workspace for platform admins', function (): void {
    $platformAdmin = User::factory()->platformAdmin()->create();

    expect($platformAdmin->is_platform_admin)->toBeTrue()
        ->and($platformAdmin->tenants()->count())->toBe(0)
        ->and($platformAdmin->tenant)->toBeNull();

    $teacher = User::factory()->create();

    expect($teacher->tenants()->count())->toBe(1)
        ->and($teacher->tenant)->not->toBeNull();
});

it('creates a platform owner from the console command', function (): void {
    /** @var TestCase $this */
    $this->artisan('platform:create-owner')
        ->expectsQuestion('Name', 'Platform Owner')
        ->expectsQuestion('Email address', 'owner@example.test')
        ->expectsQuestion('Password (minimum 8 characters)', 'password123')
        ->assertSuccessful();

    $owner = User::query()->where('email', 'owner@example.test')->firstOrFail();

    expect($owner->name)->toBe('Platform Owner')
        ->and($owner->is_platform_admin)->toBeTrue()
        ->and(Hash::check('password123', $owner->password))->toBeTrue()
        ->and($owner->tenants()->count())->toBe(0);
});
