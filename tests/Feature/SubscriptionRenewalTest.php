<?php

use App\Actions\RecordSubscriptionPayment;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

it('renews an active subscription from its current end date', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $plan = Plan::factory()->create([
        'price' => '250.00',
        'duration_days' => 30,
    ]);
    $subscription = Subscription::factory()->active()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-31 10:00:00', 'UTC'),
    ]);

    $payment = app(RecordSubscriptionPayment::class)->handle(
        subscription: $subscription,
        plan: $plan,
        amount: '250.00',
        method: PaymentMethod::InstaPay,
        reference: 'INSTA-1001',
        receiptPath: 'receipts/insta-1001.pdf',
        paidAt: '2026-12-24 09:30:00',
    );

    $subscription->refresh();

    expect($subscription->plan_id)->toBe($plan->getKey())
        ->and($subscription->ends_at->toDateTimeString())->toBe('2027-01-30 10:00:00')
        ->and($subscription->status())->toBe(SubscriptionStatus::Active)
        ->and($payment->subscription_id)->toBe($subscription->getKey())
        ->and($payment->plan_id)->toBe($plan->getKey())
        ->and($payment->amount)->toBe('250.00')
        ->and($payment->method)->toBe(PaymentMethod::InstaPay)
        ->and($payment->reference)->toBe('INSTA-1001')
        ->and($payment->receipt_path)->toBe('receipts/insta-1001.pdf')
        ->and($payment->paid_at->toDateTimeString())->toBe('2026-12-24 09:30:00');
});

it('renews a trial subscription from the end of the trial', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $plan = Plan::factory()->create(['duration_days' => 90]);
    $subscription = Subscription::factory()->trial()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-31 10:00:00', 'UTC'),
    ]);

    expect($subscription->status())->toBe(SubscriptionStatus::Trial);

    app(RecordSubscriptionPayment::class)->handle(
        subscription: $subscription,
        plan: $plan,
        amount: '400.00',
        method: PaymentMethod::VodafoneCash,
    );

    $subscription->refresh();

    expect($subscription->plan_id)->toBe($plan->getKey())
        ->and($subscription->ends_at->toDateTimeString())->toBe('2027-03-31 10:00:00')
        ->and($subscription->status())->toBe(SubscriptionStatus::Active);
});

it('renews an expired subscription from now', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $plan = Plan::factory()->create(['duration_days' => 30]);
    $subscription = Subscription::factory()->expired()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-01 10:00:00', 'UTC'),
    ]);

    expect($subscription->status())->toBe(SubscriptionStatus::Expired);

    app(RecordSubscriptionPayment::class)->handle(
        subscription: $subscription,
        plan: $plan,
        amount: '120.00',
        method: PaymentMethod::Cash,
    );

    $subscription->refresh();

    expect($subscription->plan_id)->toBe($plan->getKey())
        ->and($subscription->ends_at->toDateTimeString())->toBe('2027-01-23 10:00:00')
        ->and($subscription->status())->toBe(SubscriptionStatus::Active);
});

it('records a payment on a suspended subscription without lifting the suspension', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $plan = Plan::factory()->create(['duration_days' => 30]);
    $subscription = Subscription::factory()->suspended()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-30 10:00:00', 'UTC'),
        'suspended_at' => CarbonImmutable::parse('2026-12-20 10:00:00', 'UTC'),
    ]);

    $payment = app(RecordSubscriptionPayment::class)->handle(
        subscription: $subscription,
        plan: $plan,
        amount: '150.00',
        method: PaymentMethod::BankTransfer,
    );

    $subscription->refresh();

    expect($subscription->status())->toBe(SubscriptionStatus::Suspended)
        ->and($subscription->suspended_at?->toDateTimeString())->toBe('2026-12-20 10:00:00')
        ->and($subscription->ends_at->toDateTimeString())->toBe('2027-01-29 10:00:00')
        ->and($payment->exists)->toBeTrue()
        ->and(SubscriptionPayment::query()->count())->toBe(1);
});

it('rejects an inactive plan when recording a payment', function (): void {
    $subscription = Subscription::factory()->active()->create();
    $inactivePlan = Plan::factory()->inactive()->create();

    expect(fn () => app(RecordSubscriptionPayment::class)->handle(
        subscription: $subscription,
        plan: $inactivePlan,
        amount: '100.00',
        method: PaymentMethod::Cash,
    ))->toThrow(ValidationException::class);

    expect(SubscriptionPayment::query()->count())->toBe(0);
});
