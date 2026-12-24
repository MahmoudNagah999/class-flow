<?php

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\User;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('gives a new user workspace a seven day trial ending exactly seven days later', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 12:00:00', 'UTC'));

    $user = User::factory()->create();
    $subscription = $user->tenant->subscription()->sole();

    expect($subscription->plan_id)->toBeNull()
        ->and($subscription->starts_at->toDateTimeString())->toBe('2026-12-24 12:00:00')
        ->and($subscription->ends_at->toDateTimeString())->toBe('2026-12-31 12:00:00')
        ->and($subscription->suspended_at)->toBeNull()
        ->and($subscription->status())->toBe(SubscriptionStatus::Trial)
        ->and(Subscription::query()->where('tenant_id', $user->tenant->getKey())->count())->toBe(1);
});

it('does not create a tenant or a subscription for platform admins', function (): void {
    $admin = User::factory()->platformAdmin()->create();

    expect($admin->tenants()->count())->toBe(0)
        ->and(Subscription::query()->count())->toBe(0);
});

it('queries subscriptions of every tenant without a current tenant', function (): void {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();

    expect(app(TenantContext::class)->current())->toBeNull()
        ->and(Subscription::query()->count())->toBe(2)
        ->and(Subscription::query()->where('tenant_id', $firstUser->tenant->getKey())->exists())->toBeTrue()
        ->and(Subscription::query()->where('tenant_id', $secondUser->tenant->getKey())->exists())->toBeTrue();
});
