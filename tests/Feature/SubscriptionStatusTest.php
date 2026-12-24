<?php

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('derives the trial status for an unexpired subscription without a plan', function (): void {
    $subscription = Subscription::factory()->trial()->create();

    expect($subscription->status())->toBe(SubscriptionStatus::Trial);
});

it('derives the active status for an unexpired subscription on a plan', function (): void {
    $subscription = Subscription::factory()->active()->create();

    expect($subscription->status())->toBe(SubscriptionStatus::Active);
});

it('derives the expired status once the period has ended', function (): void {
    $subscription = Subscription::factory()->expired()->create();

    expect($subscription->status())->toBe(SubscriptionStatus::Expired);
});

it('derives the expired status at the exact expiry moment', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 12:00:00', 'UTC'));

    $subscription = Subscription::factory()->active()->create([
        'starts_at' => CarbonImmutable::parse('2026-11-24 12:00:00', 'UTC'),
        'ends_at' => CarbonImmutable::parse('2026-12-24 12:00:00', 'UTC'),
    ]);

    expect($subscription->status())->toBe(SubscriptionStatus::Expired);
});

it('derives the active status one second before the expiry moment', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 11:59:59', 'UTC'));

    $subscription = Subscription::factory()->active()->create([
        'starts_at' => CarbonImmutable::parse('2026-11-24 12:00:00', 'UTC'),
        'ends_at' => CarbonImmutable::parse('2026-12-24 12:00:00', 'UTC'),
    ]);

    expect($subscription->status())->toBe(SubscriptionStatus::Active);
});

it('derives the suspended status', function (): void {
    $subscription = Subscription::factory()->suspended()->create();

    expect($subscription->status())->toBe(SubscriptionStatus::Suspended);
});

it('derives the suspended status for a suspended subscription that has also expired', function (): void {
    $subscription = Subscription::factory()->suspended()->create([
        'starts_at' => now()->subDays(40),
        'ends_at' => now()->subDay(),
    ]);

    expect($subscription->ends_at->isPast())->toBeTrue()
        ->and($subscription->status())->toBe(SubscriptionStatus::Suspended);
});
