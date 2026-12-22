<?php

use App\Enums\BillingType;
use App\Enums\EnrollmentStatus;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Students\RelationManagers\EnrollmentsRelationManager as StudentEnrollmentsRelationManager;
use App\Filament\Resources\TeachingGroups\Pages\EditTeachingGroup;
use App\Filament\Resources\TeachingGroups\RelationManagers\EnrollmentsRelationManager as GroupEnrollmentsRelationManager;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('creates an enrollment with the submitted agreed terms', function (
    string $managerClass,
    string $pageClass,
    string $ownerType,
    string $relatedField,
): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create();
    $group = TeachingGroup::factory()->create([
        'default_billing_type' => BillingType::PerSession,
        'default_price' => 180,
    ]);
    $owner = $ownerType === 'student' ? $student : $group;

    $manager = Livewire::test($managerClass, [
        'ownerRecord' => $owner,
        'pageClass' => $pageClass,
    ]);

    $manager->callAction(TestAction::make(CreateAction::class)->table(), [
        $relatedField => $ownerType === 'student' ? $group->getKey() : $student->getKey(),
        'billing_type' => BillingType::Monthly->value,
        'agreed_price' => 275,
    ])->assertHasNoFormErrors();

    $enrollment = Enrollment::query()->firstOrFail();

    expect($enrollment->student_id)->toBe($student->getKey())
        ->and($enrollment->teaching_group_id)->toBe($group->getKey())
        ->and($enrollment->billing_type)->toBe(BillingType::Monthly)
        ->and((string) $enrollment->agreed_price)->toBe('275.00')
        ->and($enrollment->status)->toBe(EnrollmentStatus::Active);
})->with([
    'student relation manager' => [
        StudentEnrollmentsRelationManager::class,
        EditStudent::class,
        'student',
        'teaching_group_id',
    ],
    'teaching group relation manager' => [
        GroupEnrollmentsRelationManager::class,
        EditTeachingGroup::class,
        'group',
        'student_id',
    ],
]);

it('prefills billing terms from the teaching group defaults', function (
    string $managerClass,
    string $pageClass,
    string $ownerType,
    string $relatedField,
): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create();
    $group = TeachingGroup::factory()->create([
        'default_billing_type' => BillingType::Monthly,
        'default_price' => 320,
    ]);
    $owner = $ownerType === 'student' ? $student : $group;

    Livewire::test($managerClass, [
        'ownerRecord' => $owner,
        'pageClass' => $pageClass,
    ])
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            $relatedField => $ownerType === 'student' ? $group->getKey() : $student->getKey(),
        ])
        ->assertHasNoFormErrors();

    $enrollment = Enrollment::query()->firstOrFail();

    expect($enrollment->billing_type)->toBe(BillingType::Monthly)
        ->and((string) $enrollment->agreed_price)->toBe('320.00');
})->with([
    'student relation manager' => [
        StudentEnrollmentsRelationManager::class,
        EditStudent::class,
        'student',
        'teaching_group_id',
    ],
    'teaching group relation manager' => [
        GroupEnrollmentsRelationManager::class,
        EditTeachingGroup::class,
        'group',
        'student_id',
    ],
]);

it('rejects duplicate active enrollments without creating a second record', function (
    string $managerClass,
    string $pageClass,
    string $ownerType,
    string $relatedField,
): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create();
    $group = TeachingGroup::factory()->create();
    $owner = $ownerType === 'student' ? $student : $group;
    $manager = Livewire::test($managerClass, [
        'ownerRecord' => $owner,
        'pageClass' => $pageClass,
    ]);
    $data = [
        $relatedField => $ownerType === 'student' ? $group->getKey() : $student->getKey(),
        'billing_type' => BillingType::PerSession->value,
        'agreed_price' => 180,
    ];

    $manager->callAction(TestAction::make(CreateAction::class)->table(), $data)
        ->assertHasNoFormErrors();
    $manager->callAction(TestAction::make(CreateAction::class)->table(), $data);
    $manager->assertHasFormErrors([
        $relatedField => 'The student is already actively enrolled in this teaching group.',
    ]);

    expect(Enrollment::query()->count())->toBe(1);
})->with([
    'student relation manager' => [
        StudentEnrollmentsRelationManager::class,
        EditStudent::class,
        'student',
        'teaching_group_id',
    ],
    'teaching group relation manager' => [
        GroupEnrollmentsRelationManager::class,
        EditTeachingGroup::class,
        'group',
        'student_id',
    ],
]);

it('retains cancelled enrollments and allows re-enrollment', function (
    string $managerClass,
    string $pageClass,
    string $ownerType,
    string $relatedField,
): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create();
    $group = TeachingGroup::factory()->create();
    $owner = $ownerType === 'student' ? $student : $group;
    $manager = Livewire::test($managerClass, [
        'ownerRecord' => $owner,
        'pageClass' => $pageClass,
    ]);
    $relatedId = $ownerType === 'student' ? $group->getKey() : $student->getKey();

    $manager->callAction(TestAction::make(CreateAction::class)->table(), [
        $relatedField => $relatedId,
    ])->assertHasNoFormErrors();

    $cancelledEnrollment = Enrollment::query()->firstOrFail();
    $manager
        ->assertTableActionVisible('cancelEnrollment', $cancelledEnrollment)
        ->callAction(TestAction::make('cancelEnrollment')->table($cancelledEnrollment));

    $cancelledEnrollment->refresh();

    expect($cancelledEnrollment->status)->toBe(EnrollmentStatus::Cancelled)
        ->and($cancelledEnrollment->cancelled_at)->not->toBeNull()
        ->and(Enrollment::query()->count())->toBe(1);

    $manager->callAction(TestAction::make(CreateAction::class)->table(), [
        $relatedField => $relatedId,
    ])->assertHasNoFormErrors();

    $newEnrollment = Enrollment::query()->latest('id')->firstOrFail();
    $manager
        ->assertTableActionHidden('cancelEnrollment', $cancelledEnrollment)
        ->assertCanSeeTableRecords([$cancelledEnrollment, $newEnrollment])
        ->assertTableActionDoesNotExist('delete')
        ->assertTableBulkActionDoesNotExist('delete');

    expect(Enrollment::query()->count())->toBe(2)
        ->and($newEnrollment->status)->toBe(EnrollmentStatus::Active);
})->with([
    'student relation manager' => [
        StudentEnrollmentsRelationManager::class,
        EditStudent::class,
        'student',
        'teaching_group_id',
    ],
    'teaching group relation manager' => [
        GroupEnrollmentsRelationManager::class,
        EditTeachingGroup::class,
        'group',
        'student_id',
    ],
]);

it('rejects selecting another tenant\'s student or teaching group', function (
    string $managerClass,
    string $pageClass,
    string $ownerType,
    string $relatedField,
): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $this->actingAs($user);
    $context = app(TenantContext::class);
    $context->setCurrent($user->tenant);

    $student = Student::factory()->create();
    $group = TeachingGroup::factory()->create();
    $owner = $ownerType === 'student' ? $student : $group;

    $context->setCurrent($otherUser->tenant);
    $foreignRelatedRecord = $ownerType === 'student'
        ? TeachingGroup::factory()->create()
        : Student::factory()->create();
    $context->setCurrent($user->tenant);

    Livewire::test($managerClass, [
        'ownerRecord' => $owner,
        'pageClass' => $pageClass,
    ])
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            $relatedField => $foreignRelatedRecord->getKey(),
        ])
        ->assertHasFormErrors([$relatedField]);

    expect(Enrollment::query()->count())->toBe(0);
})->with([
    'student relation manager rejects foreign group' => [
        StudentEnrollmentsRelationManager::class,
        EditStudent::class,
        'student',
        'teaching_group_id',
    ],
    'teaching group relation manager rejects foreign student' => [
        GroupEnrollmentsRelationManager::class,
        EditTeachingGroup::class,
        'group',
        'student_id',
    ],
]);

it('limits enrollment edits to billing terms', function (
    string $managerClass,
    string $pageClass,
    string $ownerType,
    string $relatedField,
): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create();
    $group = TeachingGroup::factory()->create();
    $anotherStudent = Student::factory()->create();
    $anotherGroup = TeachingGroup::factory()->create();
    $owner = $ownerType === 'student' ? $student : $group;
    $enrollment = Enrollment::factory()
        ->for($student, 'student')
        ->for($group, 'teachingGroup')
        ->create();
    $manager = Livewire::test($managerClass, [
        'ownerRecord' => $owner,
        'pageClass' => $pageClass,
    ]);

    $manager->callAction(TestAction::make(EditAction::class)->table($enrollment), [
        $relatedField => $ownerType === 'student' ? $anotherGroup->getKey() : $anotherStudent->getKey(),
        'billing_type' => BillingType::Monthly->value,
        'agreed_price' => 410,
        'status' => EnrollmentStatus::Cancelled->value,
    ])->assertHasNoFormErrors();

    $enrollment->refresh();

    expect($enrollment->student_id)->toBe($student->getKey())
        ->and($enrollment->teaching_group_id)->toBe($group->getKey())
        ->and($enrollment->billing_type)->toBe(BillingType::Monthly)
        ->and((string) $enrollment->agreed_price)->toBe('410.00')
        ->and($enrollment->status)->toBe(EnrollmentStatus::Active);
})->with([
    'student relation manager' => [
        StudentEnrollmentsRelationManager::class,
        EditStudent::class,
        'student',
        'teaching_group_id',
    ],
    'teaching group relation manager' => [
        GroupEnrollmentsRelationManager::class,
        EditTeachingGroup::class,
        'group',
        'student_id',
    ],
]);
