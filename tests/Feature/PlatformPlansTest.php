<?php

use App\Filament\Platform\Resources\Plans\Pages\CreatePlan;
use App\Filament\Platform\Resources\Plans\Pages\EditPlan;
use App\Filament\Platform\Resources\Plans\Pages\ListPlans;
use App\Filament\Platform\Resources\Plans\PlanResource;
use App\Filament\Platform\Resources\Teachers\Actions\RecordPaymentAction;
use App\Models\Plan;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('platform'));
});

it('creates and edits a plan', function (): void {
    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin);

    Livewire::test(CreatePlan::class)
        ->fillForm([
            'name' => 'Monthly Plan',
            'price' => '250.00',
            'duration_days' => 30,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $plan = Plan::query()->firstOrFail();

    expect($plan->name)->toBe('Monthly Plan')
        ->and($plan->price)->toBe('250.00')
        ->and($plan->duration_days)->toBe(30)
        ->and($plan->is_active)->toBeTrue();

    Livewire::test(EditPlan::class, ['record' => $plan->getRouteKey()])
        ->fillForm([
            'name' => 'Monthly Plan Plus',
            'price' => '300.00',
            'duration_days' => 30,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($plan->refresh()->name)->toBe('Monthly Plan Plus')
        ->and($plan->price)->toBe('300.00');
});

it('deactivates a plan without deleting it', function (): void {
    $admin = User::factory()->platformAdmin()->create();
    $plan = Plan::factory()->create(['is_active' => true]);

    $this->actingAs($admin);

    Livewire::test(ListPlans::class)
        ->callAction(TestAction::make('deactivate')->table($plan))
        ->assertHasNoActionErrors();

    expect($plan->refresh()->is_active)->toBeFalse()
        ->and(Plan::query()->whereKey($plan->getKey())->exists())->toBeTrue();
});

it('never allows deleting plans', function (): void {
    $admin = User::factory()->platformAdmin()->create();
    $plan = Plan::factory()->create();

    $this->actingAs($admin);

    expect(PlanResource::canDelete($plan))->toBeFalse()
        ->and(PlanResource::canDeleteAny())->toBeFalse();

    Livewire::test(ListPlans::class)
        ->assertTableActionDoesNotExist('delete');
});

it('offers only active plans when recording a payment', function (): void {
    $activePlan = Plan::factory()->create(['name' => 'Active Plan']);
    Plan::factory()->inactive()->create(['name' => 'Archived Plan']);

    expect(array_keys(RecordPaymentAction::activePlanOptions()))->toBe([$activePlan->getKey()]);
});
