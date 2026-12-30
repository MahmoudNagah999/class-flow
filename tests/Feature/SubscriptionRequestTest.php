<?php

use App\Actions\ApproveSubscriptionRequest;
use App\Actions\RejectSubscriptionRequest;
use App\Enums\SubscriptionRequestStatus;
use App\Filament\Pages\Subscription;
use App\Filament\Platform\Resources\SubscriptionRequests\Pages\ListSubscriptionRequests;
use App\Models\Plan;
use App\Models\SubscriptionRequest;
use App\Models\User;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

function expiredTeacher(): User
{
    $user = User::factory()->create();
    $user->tenant->subscription->update(['ends_at' => now()->subDay()]);

    return $user;
}

it('lets an expired teacher request a plan and the owner approve it', function (): void {
    /** @var TestCase $this */
    Storage::fake('local');
    $user = expiredTeacher();
    $plan = Plan::factory()->create(['price' => 300, 'duration_days' => 30, 'is_active' => true]);

    $this->actingAs($user)->get('/app/subscription')->assertOk()->assertSee($plan->name);

    Filament::setCurrentPanel(Filament::getPanel('app'));
    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(Subscription::class)
        ->callAction('subscribe', [
            'method' => 'insta_pay',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ], ['plan' => $plan->getKey()])
        ->assertHasNoActionErrors();

    $request = SubscriptionRequest::query()->sole();

    expect($request->amount)->toBe('300.00')
        ->and($request->status)->toBe(SubscriptionRequestStatus::Pending);

    expect(app(ApproveSubscriptionRequest::class)->handle($request))->toBeTrue()
        ->and(app(ApproveSubscriptionRequest::class)->handle($request))->toBeFalse();

    $subscription = $user->tenant->subscription->refresh();

    expect($subscription->plan_id)->toBe($plan->getKey())
        ->and($subscription->payments()->count())->toBe(1)
        ->and($subscription->ends_at->isFuture())->toBeTrue();
});

it('rejects a pending request without extending the subscription', function (): void {
    $user = expiredTeacher();
    $request = SubscriptionRequest::query()->create([
        'subscription_id' => $user->tenant->subscription->getKey(),
        'plan_id' => Plan::factory()->create()->getKey(),
        'amount' => 300,
        'method' => 'insta_pay',
        'receipt_path' => 'receipts/x.pdf',
        'status' => SubscriptionRequestStatus::Pending,
    ]);

    expect(app(RejectSubscriptionRequest::class)->handle($request, 'blurry'))->toBeTrue()
        ->and($user->tenant->subscription->refresh()->ends_at->isPast())->toBeTrue();
});

it('shows the requests to the platform owner only', function (): void {
    /** @var TestCase $this */
    $this->actingAs(User::factory()->create())->get('/platform/subscription-requests')->assertForbidden();

    $admin = User::factory()->create();
    $admin->forceFill(['is_platform_admin' => true])->save();
    Filament::setCurrentPanel(Filament::getPanel('platform'));
    $this->actingAs($admin);

    Livewire::test(ListSubscriptionRequests::class)->assertOk();
});
