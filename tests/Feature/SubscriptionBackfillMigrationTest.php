<?php

use App\Models\Subscription;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('backfills a seven day trial for existing tenants and does not duplicate it', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00:00', 'UTC'));

    $subscribedTenant = Tenant::factory()->create();
    $existingSubscriptionId = $subscribedTenant->subscription->getKey();

    $this->travelTo(CarbonImmutable::parse('2026-12-24 09:00:00', 'UTC'));

    $trialTenant = Tenant::factory()->createQuietly();
    $otherTrialTenant = Tenant::factory()->createQuietly();

    $migration = require database_path(
        'migrations/2026_12_24_163742_backfill_tenant_trial_subscriptions.php',
    );

    $migration->up();
    $migration->up();

    expect(Subscription::query()->count())->toBe(3)
        ->and($subscribedTenant->fresh()->subscription->getKey())->toBe($existingSubscriptionId)
        ->and($subscribedTenant->fresh()->subscription->ends_at->toDateTimeString())
        ->toBe('2026-12-08 08:00:00')
        ->and($trialTenant->fresh()->subscription->plan_id)->toBeNull()
        ->and($trialTenant->fresh()->subscription->starts_at->toDateTimeString())
        ->toBe('2026-12-24 09:00:00')
        ->and($trialTenant->fresh()->subscription->ends_at->toDateTimeString())
        ->toBe('2026-12-31 09:00:00')
        ->and($otherTrialTenant->fresh()->subscription->ends_at->toDateTimeString())
        ->toBe('2026-12-31 09:00:00');
});
