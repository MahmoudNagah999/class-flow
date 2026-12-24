<?php

use App\Filament\Platform\Widgets\ExpiringSubscriptions;
use App\Filament\Platform\Widgets\MonthlyRevenue;
use App\Filament\Platform\Widgets\TenantStatusOverview;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('platform'));
});

it('counts tenants by derived subscription status', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    Subscription::factory()->trial()->create();
    Subscription::factory()->active()->count(2)->create();
    Subscription::factory()->expired()->create();
    Subscription::factory()->suspended()->create();
    Subscription::factory()->suspended()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-01 10:00:00', 'UTC'),
    ]);

    /** @var TenantStatusOverview $overview */
    $overview = Livewire::test(TenantStatusOverview::class)->instance();

    expect($overview->statusCounts())->toBe([
        'trial' => 1,
        'active' => 2,
        'expired' => 1,
        'suspended' => 2,
    ]);

    Livewire::test(TenantStatusOverview::class)
        ->assertSeeText('Tenants by subscription status')
        ->assertSeeText('Trial')
        ->assertSeeText('Active')
        ->assertSeeText('Expired')
        ->assertSeeText('Suspended');
});

it('reports revenue for the current Cairo month only', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', 'UTC'));

    $subscription = Subscription::factory()->active()->create();
    $plan = Plan::factory()->create();

    $payments = [
        // 2026-11-30 23:30 in Cairo: still November.
        ['paid_at' => CarbonImmutable::parse('2026-11-30 21:30:00', 'UTC'), 'amount' => '10.00'],
        // 2026-12-01 00:30 in Cairo: December has started.
        ['paid_at' => CarbonImmutable::parse('2026-11-30 22:30:00', 'UTC'), 'amount' => '20.00'],
        // 2026-12-31 23:30 in Cairo: still December.
        ['paid_at' => CarbonImmutable::parse('2026-12-31 21:30:00', 'UTC'), 'amount' => '40.00'],
        // 2027-01-01 00:30 in Cairo: January has started.
        ['paid_at' => CarbonImmutable::parse('2026-12-31 22:30:00', 'UTC'), 'amount' => '80.00'],
    ];

    foreach ($payments as $payment) {
        SubscriptionPayment::factory()->create([
            'subscription_id' => $subscription->getKey(),
            'plan_id' => $plan->getKey(),
            ...$payment,
        ]);
    }

    /** @var MonthlyRevenue $revenue */
    $revenue = Livewire::test(MonthlyRevenue::class)->instance();

    expect($revenue->monthRevenue())->toBe(60.0)
        ->and($revenue->monthPaymentCount())->toBe(2);
});

it('lists subscriptions ending within three days that are not suspended', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $endingSoon = Subscription::factory()->active()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-26 10:00:00', 'UTC'),
    ]);
    $endingAtTheLimit = Subscription::factory()->active()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-27 10:00:00', 'UTC'),
    ]);
    $endingLater = Subscription::factory()->active()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-28 10:00:00', 'UTC'),
    ]);
    $suspended = Subscription::factory()->suspended()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-25 10:00:00', 'UTC'),
    ]);
    $alreadyEnded = Subscription::factory()->expired()->create([
        'ends_at' => CarbonImmutable::parse('2026-12-23 10:00:00', 'UTC'),
    ]);

    Livewire::test(ExpiringSubscriptions::class)
        ->assertCanSeeTableRecords([$endingSoon, $endingAtTheLimit])
        ->assertCanNotSeeTableRecords([$endingLater, $suspended, $alreadyEnded]);
});
