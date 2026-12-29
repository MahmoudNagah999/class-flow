<?php

use App\Actions\EnrollStudent;
use App\Enums\BillingType;
use App\Enums\EnrollmentStatus;
use App\Enums\GroupType;
use App\Enums\StudentStatus;
use App\Filament\Resources\TeachingGroups\Pages\CreateTeachingGroup;
use App\Filament\Resources\TeachingGroups\Pages\EditTeachingGroup;
use App\Filament\Resources\TeachingGroups\RelationManagers\EnrollmentsRelationManager;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;

uses(RefreshDatabase::class);

function teachingGroupFormData(array $overrides = []): array
{
    return [
        'name' => 'Mathematics Group',
        'group_type' => GroupType::Group->value,
        'default_billing_type' => BillingType::Monthly->value,
        'default_price' => 250,
        'status' => 'active',
        ...$overrides,
    ];
}

it('creates a teaching group and enrolls the selected existing students', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $firstStudent = Student::factory()->create();
    $secondStudent = Student::factory()->create();

    Livewire::test(CreateTeachingGroup::class)
        ->fillForm(teachingGroupFormData([
            'students' => [$firstStudent->getKey(), $secondStudent->getKey()],
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $group = TeachingGroup::query()->where('name', 'Mathematics Group')->firstOrFail();
    $enrollments = Enrollment::query()
        ->where('teaching_group_id', $group->getKey())
        ->get();

    expect($enrollments)->toHaveCount(2)
        ->and($enrollments->pluck('student_id')->sort()->values()->all())
        ->toBe([$firstStudent->getKey(), $secondStudent->getKey()]);

    foreach ($enrollments as $enrollment) {
        expect($enrollment->billing_type)->toBe(BillingType::Monthly)
            ->and((string) $enrollment->agreed_price)->toBe('250.00')
            ->and($enrollment->status)->toBe(EnrollmentStatus::Active);
    }
});

it('creates a new student from the students select and enrolls them automatically', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $component = Livewire::test(CreateTeachingGroup::class)
        ->fillForm(teachingGroupFormData())
        ->callFormComponentAction('students', 'createOption', [
            'name' => 'New Student',
            'phone' => '01099999999',
            'email' => 'new.student@example.test',
            'parent_name' => 'Parent Name',
            'parent_phone' => '01088888888',
        ])
        ->assertHasNoFormComponentActionErrors();

    $student = Student::query()->where('name', 'New Student')->firstOrFail();

    expect($student->status)->toBe(StudentStatus::Active)
        ->and($student->phone)->toBe('01099999999')
        ->and($student->tenant_id)->toBe($user->tenant->getKey());

    $component
        ->assertFormSet(['students' => [$student->getKey()]])
        ->call('create')
        ->assertHasNoFormErrors();

    $group = TeachingGroup::query()->where('name', 'Mathematics Group')->firstOrFail();

    expect(Enrollment::query()
        ->where('teaching_group_id', $group->getKey())
        ->where('student_id', $student->getKey())
        ->count())->toBe(1);
});

it('rejects another teacher\'s student when creating a teaching group', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $context = app(TenantContext::class);

    $context->setCurrent($otherUser->tenant);
    $foreignStudent = Student::factory()->create();

    $this->actingAs($user);
    $context->setCurrent($user->tenant);

    Livewire::test(CreateTeachingGroup::class)
        ->fillForm(teachingGroupFormData([
            'students' => [$foreignStudent->getKey()],
        ]))
        ->call('create')
        ->assertHasFormErrors(['students']);

    expect(TeachingGroup::query()->count())->toBe(0)
        ->and(Enrollment::query()->count())->toBe(0);
});

it('rejects more than one student for an individual teaching group', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $firstStudent = Student::factory()->create();
    $secondStudent = Student::factory()->create();

    Livewire::test(CreateTeachingGroup::class)
        ->fillForm(teachingGroupFormData([
            'group_type' => GroupType::Individual->value,
            'students' => [$firstStudent->getKey(), $secondStudent->getKey()],
        ]))
        ->call('create')
        ->assertHasFormErrors(['students']);

    expect(TeachingGroup::query()->count())->toBe(0)
        ->and(Enrollment::query()->count())->toBe(0);
});

it('rolls back the teaching group when an enrollment fails', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $firstStudent = Student::factory()->create();
    $secondStudent = Student::factory()->create();

    $fakeEnrollStudent = new class extends EnrollStudent
    {
        public int $calls = 0;

        public function handle(
            Student $student,
            TeachingGroup $group,
            BillingType|string|null $billingType = null,
            int|float|string|null $agreedPrice = null,
            ?string $enrolledAt = null,
        ): Enrollment {
            $this->calls++;

            if ($this->calls > 1) {
                throw new RuntimeException('Enrollment failed.');
            }

            return parent::handle($student, $group, $billingType, $agreedPrice, $enrolledAt);
        }
    };

    $this->app->instance(EnrollStudent::class, $fakeEnrollStudent);

    Livewire::test(CreateTeachingGroup::class)
        ->fillForm(teachingGroupFormData([
            'students' => [$firstStudent->getKey(), $secondStudent->getKey()],
        ]))
        ->call('create')
        ->assertHasFormErrors(['students']);

    expect(TeachingGroup::query()->count())->toBe(0)
        ->and(Enrollment::query()->count())->toBe(0)
        ->and($fakeEnrollStudent->calls)->toBe(2);
});

it('creates a new student from the enrollment relation manager student select', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $group = TeachingGroup::factory()->create([
        'default_billing_type' => BillingType::Monthly,
        'default_price' => 200,
    ]);

    $manager = Livewire::test(EnrollmentsRelationManager::class, [
        'ownerRecord' => $group,
        'pageClass' => EditTeachingGroup::class,
    ])->mountAction(TestAction::make(CreateAction::class)->table());

    $livewire = $manager->instance();

    expect($livewire)->toBeInstanceOf(EnrollmentsRelationManager::class);
    assert($livewire instanceof EnrollmentsRelationManager);

    $formName = (string) $livewire->getMountedActionSchemaName();

    $manager
        ->callFormComponentAction('student_id', 'createOption', [
            'name' => 'Relation Student',
            'phone' => '01011112222',
        ], [], $formName)
        ->assertHasNoFormComponentActionErrors();

    $student = Student::query()->where('name', 'Relation Student')->firstOrFail();

    expect($student->status)->toBe(StudentStatus::Active)
        ->and($student->tenant_id)->toBe($user->tenant->getKey());

    $manager
        ->fillForm([
            'student_id' => $student->getKey(),
            'billing_type' => BillingType::Monthly->value,
            'agreed_price' => 200,
        ])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect(Enrollment::query()
        ->where('student_id', $student->getKey())
        ->where('teaching_group_id', $group->getKey())
        ->count())->toBe(1);
});
