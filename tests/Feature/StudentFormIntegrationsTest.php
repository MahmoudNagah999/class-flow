<?php

use App\Enums\BillingType;
use App\Enums\ChargeType;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Charges\Pages\CreateCharge;
use App\Filament\Resources\Charges\Pages\ListCharges;
use App\Filament\Resources\Payments\Pages\CreatePayment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\ListStudents;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'charge_type' => ChargeType::Monthly->value,
            'amount' => 250,
            'billing_period' => '2026-12',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $charge = Charge::query()->where('student_id', $student->getKey())->firstOrFail();

    Livewire::test(ListCharges::class)
        ->assertCanSeeTableRecords([$charge])
        ->assertSeeText($student->name);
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
