<?php

use App\Actions\RecordPayment;
use App\Enums\BillingType;
use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Charges\Pages\CreateCharge;
use App\Filament\Resources\Charges\Pages\EditCharge;
use App\Filament\Resources\Charges\Pages\ListCharges;
use App\Filament\Resources\Payments\Pages\CreatePayment;
use App\Filament\Resources\Payments\Pages\EditPayment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Filament\Resources\Students\RelationManagers\ChargesRelationManager;
use App\Filament\Resources\Students\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\TeachingGroups\Pages\EditTeachingGroup;
use App\Filament\Resources\TeachingGroups\RelationManagers\EnrollmentsRelationManager;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('requires one student name no longer than 255 characters', function (): void {
    Livewire::test(CreateStudent::class)
        ->fillForm(['name' => null])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required']);

    Livewire::test(CreateStudent::class)
        ->fillForm(['name' => str_repeat('A', 256)])
        ->call('create')
        ->assertHasFormErrors(['name' => 'max']);
});

it('selects a student by name when creating a charge and shows the name in its table', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(CreateStudent::class)
        ->fillForm(['name' => 'Mona Hassan'])
        ->call('create')
        ->assertHasNoFormErrors();

    $student = Student::query()->where('name', 'Mona Hassan')->firstOrFail();

    Livewire::test(ListStudents::class)
        ->assertCanSeeTableRecords([$student])
        ->assertSeeText($student->name);

    Livewire::test(CreateCharge::class)
        ->fillForm([
            'student_id' => $student->getKey(),
            'amount' => 250,
            'billing_period' => '2026-12',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $charge = Charge::query()->where('student_id', $student->getKey())->firstOrFail();

    expect($charge->charge_type)->toBe(ChargeType::Monthly)
        ->and($charge->status)->toBe(ChargeStatus::Valid)
        ->and($charge->tenant_id)->toBe($student->tenant_id);

    Livewire::test(ListCharges::class)
        ->assertCanSeeTableRecords([$charge])
        ->assertSeeText($student->name);
});

it('creates a monthly charge from a student relation manager for the current tenant', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $student = Student::factory()->create();

    Livewire::test(ChargesRelationManager::class, [
        'ownerRecord' => $student,
        'pageClass' => EditStudent::class,
    ])
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'amount' => 325,
            'billing_period' => '2026-12',
        ])
        ->assertHasNoFormErrors();

    $charge = Charge::query()->where('student_id', $student->getKey())->firstOrFail();

    expect($charge->charge_type)->toBe(ChargeType::Monthly)
        ->and($charge->status)->toBe(ChargeStatus::Valid)
        ->and($charge->tenant_id)->toBe($student->tenant_id)
        ->and($charge->billing_period)->toBe('2026-12');
});

it('requires a billing period when creating a charge from a student relation manager', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $student = Student::factory()->create();

    Livewire::test(ChargesRelationManager::class, [
        'ownerRecord' => $student,
        'pageClass' => EditStudent::class,
    ])
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'amount' => 325,
        ])
        ->assertHasFormErrors(['billing_period' => 'required']);

    expect(Charge::query()->count())->toBe(0);
});

it('requires a valid billing period when creating a charge', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $student = Student::factory()->create();

    Livewire::test(CreateCharge::class)
        ->fillForm([
            'student_id' => $student->getKey(),
            'amount' => 250,
        ])
        ->call('create')
        ->assertHasFormErrors(['billing_period' => 'required']);

    Livewire::test(CreateCharge::class)
        ->fillForm([
            'student_id' => $student->getKey(),
            'amount' => 250,
            'billing_period' => '2026-13',
        ])
        ->call('create')
        ->assertHasFormErrors(['billing_period' => 'regex']);

    expect(Charge::query()->count())->toBe(0);
});

it('does not require a billing period when editing a per-session charge and keeps its type and student unchanged', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $student = Student::factory()->create();
    $anotherStudent = Student::factory()->create();
    $charge = Charge::query()->create([
        'student_id' => $student->getKey(),
        'charge_type' => ChargeType::PerSession,
        'status' => ChargeStatus::Valid,
        'amount' => 150,
    ]);

    Livewire::test(EditCharge::class, ['record' => $charge->getRouteKey()])
        ->fillForm([
            'student_id' => $anotherStudent->getKey(),
            'charge_type' => ChargeType::Monthly->value,
            'amount' => 175,
            'billing_period' => null,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(ChargesRelationManager::class, [
        'ownerRecord' => $student,
        'pageClass' => EditStudent::class,
    ])
        ->callAction(TestAction::make('edit')->table($charge), [
            'charge_type' => ChargeType::Monthly->value,
            'amount' => 185,
            'billing_period' => null,
        ])
        ->assertHasNoFormErrors();

    $charge->refresh();

    expect($charge->student_id)->toBe($student->getKey())
        ->and($charge->charge_type)->toBe(ChargeType::PerSession)
        ->and($charge->amount)->toBe('185.00')
        ->and($charge->billing_period)->toBeNull();
});

it('selects a student by name when creating a payment and shows the name in its table', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(CreateStudent::class)
        ->fillForm(['name' => 'Sara Mahmoud'])
        ->call('create')
        ->assertHasNoFormErrors();

    $student = Student::query()->where('name', 'Sara Mahmoud')->firstOrFail();

    Livewire::test(CreatePayment::class)
        ->fillForm([
            'student_id' => $student->getKey(),
            'payment_method' => PaymentMethod::Cash->value,
            'amount' => 125,
            'received_at' => '2026-12-22 12:00:00',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $payment = Payment::query()->where('student_id', $student->getKey())->firstOrFail();

    Livewire::test(ListPayments::class)
        ->assertCanSeeTableRecords([$payment])
        ->assertSeeText($student->name);
});

it('creates valid payments from the payments resource and student relation manager', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $student = Student::factory()->create();

    Livewire::test(CreatePayment::class)
        ->fillForm([
            'student_id' => $student->getKey(),
            'payment_method' => PaymentMethod::InstaPay->value,
            'amount' => 125,
            'received_at' => '2026-12-22 12:00:00',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $resourcePayment = Payment::query()
        ->where('payment_method', PaymentMethod::InstaPay->value)
        ->firstOrFail();

    Livewire::test(PaymentsRelationManager::class, [
        'ownerRecord' => $student,
        'pageClass' => EditStudent::class,
    ])
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'payment_method' => PaymentMethod::VodafoneCash->value,
            'amount' => 75,
            'received_at' => '2026-12-22 13:00:00',
        ])
        ->assertHasNoFormErrors()
        ->assertSeeText('13:00:00');

    $relationPayment = Payment::query()
        ->where('payment_method', PaymentMethod::VodafoneCash->value)
        ->firstOrFail();

    expect($resourcePayment->status)->toBe(PaymentStatus::Valid)
        ->and($resourcePayment->tenant_id)->toBe($student->tenant_id)
        ->and($relationPayment->status)->toBe(PaymentStatus::Valid)
        ->and($relationPayment->tenant_id)->toBe($student->tenant_id);
});

it('offers every payment method with its label on the payment forms', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $student = Student::factory()->create();

    $options = [
        PaymentMethod::Cash->value => 'Cash',
        PaymentMethod::BankTransfer->value => 'Bank transfer',
        PaymentMethod::Card->value => 'Card',
        PaymentMethod::MobileWallet->value => 'Mobile wallet',
        PaymentMethod::InstaPay->value => 'InstaPay',
        PaymentMethod::VodafoneCash->value => 'Vodafone Cash',
        PaymentMethod::Other->value => 'Other',
    ];

    Livewire::test(CreatePayment::class)
        ->assertFormFieldExists('payment_method', 'form', fn (Select $field): bool => $field->getOptions() === $options);

    Livewire::test(PaymentsRelationManager::class, [
        'ownerRecord' => $student,
        'pageClass' => EditStudent::class,
    ])
        ->assertFormFieldExists('payment_method', 'form', fn (Select $field): bool => $field->getOptions() === $options);
});

it('scopes payment history to the current tenant', function (): void {
    $firstUser = User::factory()->create();
    app(TenantContext::class)->setCurrent($firstUser->tenant);
    $firstStudent = Student::factory()->create();
    $firstPayment = app(RecordPayment::class)->handle($firstStudent, 120);

    $secondUser = User::factory()->create();
    $this->actingAs($secondUser);
    app(TenantContext::class)->setCurrent($secondUser->tenant);
    $secondStudent = Student::factory()->create();
    $secondPayment = app(RecordPayment::class)->handle($secondStudent, 80);

    expect(Payment::query()->pluck('id')->all())->toBe([$secondPayment->getKey()]);

    Livewire::test(ListPayments::class)
        ->assertCanSeeTableRecords([$secondPayment])
        ->assertCanNotSeeTableRecords([$firstPayment]);
});

it('cancels a payment from the edit form', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $student = Student::factory()->create();
    $payment = Payment::factory()->for($student)->create([
        'payment_method' => PaymentMethod::InstaPay,
        'status' => PaymentStatus::Valid,
    ]);

    Livewire::test(EditPayment::class, ['record' => $payment->getRouteKey()])
        ->fillForm(['status' => PaymentStatus::Cancelled->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Cancelled);
});

it('enters and displays payment received times in the tenant timezone', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $student = Student::factory()->create();

    Livewire::test(CreatePayment::class)
        ->fillForm([
            'student_id' => $student->getKey(),
            'payment_method' => PaymentMethod::Cash->value,
            'amount' => 125,
            'received_at' => '2026-12-22 12:00:00',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $payment = Payment::query()->firstOrFail();

    expect(DB::table('payments')->where('id', $payment->getKey())->value('received_at'))
        ->toBe('2026-12-22 10:00:00');

    Livewire::test(ListPayments::class)
        ->assertCanSeeTableRecords([$payment])
        ->assertSeeText('12:00:00');

    Livewire::test(EditPayment::class, ['record' => $payment->getRouteKey()])
        ->assertSet('data.received_at', '2026-12-22 12:00:00')
        ->fillForm(['received_at' => '2026-12-22 14:30:00'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(DB::table('payments')->where('id', $payment->getKey())->value('received_at'))
        ->toBe('2026-12-22 12:30:00');
});

it('selects a student by name when enrolling and shows the name in the enrollment table', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(CreateStudent::class)
        ->fillForm(['name' => 'Laila Fathy'])
        ->call('create')
        ->assertHasNoFormErrors();

    $student = Student::query()->where('name', 'Laila Fathy')->firstOrFail();
    $group = TeachingGroup::factory()->create();

    $enrollments = Livewire::test(EnrollmentsRelationManager::class, [
        'ownerRecord' => $group,
        'pageClass' => EditTeachingGroup::class,
    ]);

    $enrollments->callAction(TestAction::make(CreateAction::class)->table(), [
        'student_id' => $student->getKey(),
        'billing_type' => BillingType::Monthly->value,
        'agreed_price' => 250,
    ])->assertHasNoFormErrors();

    $enrollment = Enrollment::query()->where('student_id', $student->getKey())->firstOrFail();

    $enrollments
        ->assertCanSeeTableRecords([$enrollment])
        ->assertSeeText($student->name);

    expect($enrollment->status)->toBe(EnrollmentStatus::Active);
});
