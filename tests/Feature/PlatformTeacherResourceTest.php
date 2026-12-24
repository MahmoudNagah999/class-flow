<?php

use App\Enums\PaymentMethod;
use App\Filament\Platform\Resources\Teachers\Pages\ListTeachers;
use App\Filament\Platform\Resources\Teachers\Pages\ViewTeacher;
use App\Filament\Platform\Resources\Teachers\RelationManagers\PaymentsRelationManager;
use App\Filament\Platform\Resources\Teachers\TeacherResource;
use App\Models\Plan;
use App\Models\Student;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('platform'));
});

it('shows each teacher with the student count of their own workspace', function (): void {
    $admin = User::factory()->platformAdmin()->create();
    $firstTeacher = User::factory()->create();
    $secondTeacher = User::factory()->create();

    app(TenantContext::class)->setCurrent($firstTeacher->tenant);
    Student::factory()->count(3)->create([
        'name' => 'First Workspace Student',
    ]);

    app(TenantContext::class)->setCurrent($secondTeacher->tenant);
    Student::factory()->count(2)->create([
        'name' => 'Second Workspace Student',
    ]);

    $this->actingAs($admin);

    Livewire::test(ListTeachers::class)
        ->assertCanSeeTableRecords([$firstTeacher, $secondTeacher])
        ->assertCanNotSeeTableRecords([$admin])
        ->assertTableColumnStateSet('students_count', 3, $firstTeacher)
        ->assertTableColumnStateSet('students_count', 2, $secondTeacher);
});

it('searches teachers and filters them by subscription status', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $admin = User::factory()->platformAdmin()->create();

    $activeTeacher = User::factory()->create(['name' => 'Nour Active']);
    $activeTeacher->tenant->subscription->update([
        'plan_id' => Plan::factory()->create()->getKey(),
        'ends_at' => CarbonImmutable::parse('2027-01-20 10:00:00', 'UTC'),
    ]);

    $expiredTeacher = User::factory()->create(['name' => 'Hany Expired']);
    $expiredTeacher->tenant->subscription->update([
        'plan_id' => Plan::factory()->create()->getKey(),
        'ends_at' => CarbonImmutable::parse('2026-12-20 10:00:00', 'UTC'),
    ]);

    $this->actingAs($admin);

    Livewire::test(ListTeachers::class)
        ->searchTable('Nour')
        ->assertCanSeeTableRecords([$activeTeacher])
        ->assertCanNotSeeTableRecords([$expiredTeacher]);

    Livewire::test(ListTeachers::class)
        ->filterTable('subscription_status', 'expired')
        ->assertCanSeeTableRecords([$expiredTeacher])
        ->assertCanNotSeeTableRecords([$activeTeacher]);
});

it('shows the teacher, subscription, payment history and student count without any student data', function (): void {
    $admin = User::factory()->platformAdmin()->create();
    $teacher = User::factory()->create([
        'name' => 'Salma Teacher',
        'email' => 'salma@example.test',
    ]);

    app(TenantContext::class)->setCurrent($teacher->tenant);
    Student::factory()->count(3)->create(['name' => 'Ziad Confidential']);

    $plan = Plan::factory()->create([
        'name' => 'Termly Plan',
        'duration_days' => 90,
        'price' => '900.00',
    ]);
    $subscription = $teacher->tenant->subscription;
    $subscription->update([
        'plan_id' => $plan->getKey(),
        'ends_at' => CarbonImmutable::parse('2027-02-20 10:00:00', 'UTC'),
    ]);

    $payment = SubscriptionPayment::factory()->create([
        'subscription_id' => $subscription->getKey(),
        'plan_id' => $plan->getKey(),
        'amount' => '900.00',
        'method' => PaymentMethod::InstaPay,
        'reference' => 'INSTA-777',
    ]);

    $this->actingAs($admin);

    expect($teacher->tenant->studentsCount())->toBe(3);

    Livewire::test(ViewTeacher::class, ['record' => $teacher->getRouteKey()])
        ->assertSeeText('Salma Teacher')
        ->assertSeeText('salma@example.test')
        ->assertSeeText('Termly Plan')
        ->assertSeeText('Active')
        ->assertSeeInOrder(['Students', '3'])
        ->assertDontSeeText('Ziad Confidential');

    Livewire::test(PaymentsRelationManager::class, [
        'ownerRecord' => $teacher,
        'pageClass' => ViewTeacher::class,
    ])
        ->assertCanSeeTableRecords([$payment])
        ->assertSeeText('INSTA-777');
});

it('never allows creating, editing or deleting teachers', function (): void {
    $admin = User::factory()->platformAdmin()->create();
    $teacher = User::factory()->create();

    $this->actingAs($admin);

    expect(TeacherResource::canCreate())->toBeFalse()
        ->and(TeacherResource::canEdit($teacher))->toBeFalse()
        ->and(TeacherResource::canDelete($teacher))->toBeFalse()
        ->and(TeacherResource::canDeleteAny())->toBeFalse();

    Livewire::test(ListTeachers::class)
        ->assertActionDoesNotExist('create')
        ->assertTableActionDoesNotExist('edit')
        ->assertTableActionDoesNotExist('delete');
});

it('records a subscription payment from the teacher list', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $admin = User::factory()->platformAdmin()->create();
    $teacher = User::factory()->create();
    $plan = Plan::factory()->create([
        'price' => '300.00',
        'duration_days' => 30,
    ]);
    $subscription = $teacher->tenant->subscription;
    $subscription->update([
        'ends_at' => CarbonImmutable::parse('2027-01-03 10:00:00', 'UTC'),
    ]);

    $this->actingAs($admin);

    Livewire::test(ListTeachers::class)
        ->callAction(TestAction::make('recordPayment')->table($teacher), [
            'plan_id' => $plan->getKey(),
            'amount' => '300.00',
            'method' => PaymentMethod::InstaPay->value,
            'reference' => 'INSTA-555',
            'paid_at' => '2026-12-24 09:00:00',
        ])
        ->assertHasNoActionErrors();

    $payment = SubscriptionPayment::query()->firstOrFail();
    $subscription->refresh();

    expect($subscription->plan_id)->toBe($plan->getKey())
        ->and($subscription->ends_at->toDateTimeString())->toBe('2027-02-02 10:00:00')
        ->and($payment->subscription_id)->toBe($subscription->getKey())
        ->and($payment->amount)->toBe('300.00')
        ->and($payment->method)->toBe(PaymentMethod::InstaPay)
        ->and($payment->reference)->toBe('INSTA-555')
        ->and($payment->paid_at->toDateTimeString())->toBe('2026-12-24 09:00:00');
});

it('extends, suspends and reactivates a subscription from the teacher list', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $admin = User::factory()->platformAdmin()->create();
    $teacher = User::factory()->create();
    $subscription = $teacher->tenant->subscription;
    $subscription->update([
        'ends_at' => CarbonImmutable::parse('2026-12-31 10:00:00', 'UTC'),
    ]);

    $this->actingAs($admin);

    Livewire::test(ListTeachers::class)
        ->callAction(TestAction::make('extendSubscription')->table($teacher), ['days' => 15])
        ->assertHasNoActionErrors();

    expect($subscription->refresh()->ends_at->toDateTimeString())->toBe('2027-01-15 10:00:00')
        ->and($subscription->suspended_at)->toBeNull();

    Livewire::test(ListTeachers::class)
        ->callAction(TestAction::make('suspendSubscription')->table($teacher))
        ->assertHasNoActionErrors();

    expect($subscription->refresh()->suspended_at?->toDateTimeString())->toBe('2026-12-24 10:00:00');

    Livewire::test(ListTeachers::class)
        ->assertTableActionHidden('suspendSubscription', $teacher)
        ->assertTableActionVisible('reactivateSubscription', $teacher)
        ->callAction(TestAction::make('reactivateSubscription')->table($teacher))
        ->assertHasNoActionErrors();

    expect($subscription->refresh()->suspended_at)->toBeNull();
});

it('forbids teachers from reaching the platform teacher and plan pages', function (string $path): void {
    $teacher = User::factory()->create();

    $this->actingAs($teacher)
        ->get($path)
        ->assertForbidden();
})->with([
    'teachers' => '/platform/teachers',
    'plans' => '/platform/plans',
]);

it('forbids teachers from downloading subscription receipts', function (): void {
    $teacher = User::factory()->create();
    $payment = SubscriptionPayment::factory()->create([
        'receipt_path' => 'receipts/insta-777.pdf',
    ]);

    $this->actingAs($teacher)
        ->get(route('platform.receipts.download', $payment))
        ->assertForbidden();
});

it('lets platform admins download subscription receipts', function (): void {
    Storage::fake('local');

    $admin = User::factory()->platformAdmin()->create();
    $payment = SubscriptionPayment::factory()->create([
        'receipt_path' => 'receipts/insta-777.pdf',
    ]);
    Storage::disk('local')->put('receipts/insta-777.pdf', 'receipt contents');

    $this->actingAs($admin)
        ->get(route('platform.receipts.download', $payment))
        ->assertOk()
        ->assertDownload('insta-777.pdf');
});
