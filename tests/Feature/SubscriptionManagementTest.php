<?php

use App\Actions\ExtendSubscription;
use App\Actions\ReactivateSubscription;
use App\Actions\SuspendSubscription;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('extends an active subscription from its current end date', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $subscription = Subscription::factory()->active()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-31 10:00:00', 'UTC'),
    ]);

    $extended = app(ExtendSubscription::class)->handle($subscription, 10);

    expect($extended->ends_at->toDateTimeString())->toBe('2027-01-10 10:00:00')
        ->and($subscription->refresh()->ends_at->toDateTimeString())->toBe('2027-01-10 10:00:00');
});

it('extends an expired subscription from now', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $subscription = Subscription::factory()->expired()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-01 10:00:00', 'UTC'),
    ]);

    app(ExtendSubscription::class)->handle($subscription, 5);

    expect($subscription->refresh()->ends_at->toDateTimeString())->toBe('2026-12-29 10:00:00')
        ->and($subscription->status())->toBe(SubscriptionStatus::Active);
});

it('suspends a subscription', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $subscription = Subscription::factory()->active()->create();

    expect($subscription->status())->toBe(SubscriptionStatus::Active);

    app(SuspendSubscription::class)->handle($subscription);

    expect($subscription->refresh()->suspended_at?->toDateTimeString())->toBe('2026-12-24 10:00:00')
        ->and($subscription->status())->toBe(SubscriptionStatus::Suspended);
});

it('reactivates a suspended subscription', function (): void {
    $subscription = Subscription::factory()->suspended()->create();

    expect($subscription->status())->toBe(SubscriptionStatus::Suspended);

    app(ReactivateSubscription::class)->handle($subscription);

    expect($subscription->refresh()->suspended_at)->toBeNull()
        ->and($subscription->status())->toBe(SubscriptionStatus::Active);
});

it('keeps the original suspension moment when suspending twice', function (): void {
    $subscription = Subscription::factory()->active()->create();

    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));
    app(SuspendSubscription::class)->handle($subscription);

    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00:00', 'UTC'));
    app(SuspendSubscription::class)->handle($subscription);

    expect($subscription->refresh()->suspended_at?->toDateTimeString())->toBe('2026-12-24 10:00:00');
});

it('ignores reactivating a subscription that is not suspended', function (): void {
    $subscription = Subscription::factory()->active()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-31 10:00:00', 'UTC'),
    ]);

    app(ReactivateSubscription::class)->handle($subscription);

    expect($subscription->refresh()->suspended_at)->toBeNull()
        ->and($subscription->ends_at->toDateTimeString())->toBe('2026-12-31 10:00:00');
});
