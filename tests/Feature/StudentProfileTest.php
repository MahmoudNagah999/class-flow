<?php

use App\Actions\CancelEnrollment;
use App\Enums\AttendanceStatus;
use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\ViewStudent;
use App\Filament\Resources\Students\RelationManagers\AttendancesRelationManager;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Session;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows all student personal details on the profile view page', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create([
        'name' => 'Maya Hassan',
        'email' => 'maya@example.test',
        'phone' => '01012345678',
        'parent_name' => 'Hassan Ali',
        'parent_relationship' => 'Father',
        'parent_phone' => '01087654321',
        'parent_email' => 'hassan@example.test',
    ]);

    Livewire::test(ViewStudent::class, ['record' => $student->getRouteKey()])
        ->assertSet('data.name', 'Maya Hassan')
        ->assertSet('data.email', 'maya@example.test')
        ->assertSet('data.phone', '01012345678')
        ->assertSet('data.status', 'active')
        ->assertSet('data.parent_name', 'Hassan Ali')
        ->assertSet('data.parent_relationship', 'Father')
        ->assertSet('data.parent_phone', '01087654321')
        ->assertSet('data.parent_email', 'hassan@example.test')
        ->assertSeeText('Student information')
        ->assertSeeText('Parent or guardian')
        ->assertDontSeeText('Contact information');
});

it('only exposes the simplified student fields on the student form', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(CreateStudent::class)
        ->assertFormFieldExists('name')
        ->assertFormFieldExists('status')
        ->assertFormFieldExists('email')
        ->assertFormFieldExists('phone')
        ->assertFormFieldExists('parent_name')
        ->assertFormFieldExists('parent_relationship')
        ->assertFormFieldExists('parent_phone')
        ->assertFormFieldExists('parent_email')
        ->assertFormFieldDoesNotExist('id')
        ->assertFormFieldDoesNotExist('student_code')
        ->assertFormFieldDoesNotExist('date_of_birth')
        ->assertFormFieldDoesNotExist('gender')
        ->assertFormFieldDoesNotExist('address')
        ->assertFormFieldDoesNotExist('notes');
});

it('lists only the selected student attendance newest session first and filters it', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create();
    $otherStudent = Student::factory()->create();
    $mathGroup = TeachingGroup::factory()->create(['name' => 'Mathematics']);
    $scienceGroup = TeachingGroup::factory()->create(['name' => 'Science']);
    $mathEnrollment = Enrollment::factory()
        ->for($student)
        ->for($mathGroup, 'teachingGroup')
        ->create();
    $scienceEnrollment = Enrollment::factory()
        ->for($student)
        ->for($scienceGroup, 'teachingGroup')
        ->create();
    $otherEnrollment = Enrollment::factory()
        ->for($otherStudent)
        ->for($mathGroup, 'teachingGroup')
        ->create();

    $olderSession = Session::query()->create([
        'teaching_group_id' => $mathGroup->getKey(),
        'starts_at' => '2026-01-10 09:00:00',
        'status' => 'completed',
    ]);
    $scienceSession = Session::query()->create([
        'teaching_group_id' => $scienceGroup->getKey(),
        'starts_at' => '2026-02-10 09:00:00',
        'status' => 'completed',
    ]);
    $newestSession = Session::query()->create([
        'teaching_group_id' => $mathGroup->getKey(),
        'starts_at' => '2026-03-10 09:00:00',
        'status' => 'completed',
    ]);
    $otherStudentSession = Session::query()->create([
        'teaching_group_id' => $mathGroup->getKey(),
        'starts_at' => '2026-04-10 09:00:00',
        'status' => 'completed',
    ]);

    $olderAttendance = Attendance::query()->create([
        'session_id' => $olderSession->getKey(),
        'enrollment_id' => $mathEnrollment->getKey(),
        'status' => AttendanceStatus::Present,
        'chargeable' => true,
        'recorded_at' => '2026-01-10 10:00:00',
    ]);
    $scienceAttendance = Attendance::query()->create([
        'session_id' => $scienceSession->getKey(),
        'enrollment_id' => $scienceEnrollment->getKey(),
        'status' => AttendanceStatus::Absent,
        'chargeable' => false,
        'recorded_at' => '2026-02-10 10:00:00',
    ]);
    $newestAttendance = Attendance::query()->create([
        'session_id' => $newestSession->getKey(),
        'enrollment_id' => $mathEnrollment->getKey(),
        'status' => AttendanceStatus::Late,
        'chargeable' => true,
        'recorded_at' => '2026-03-10 10:00:00',
    ]);
    $otherStudentAttendance = Attendance::query()->create([
        'session_id' => $otherStudentSession->getKey(),
        'enrollment_id' => $otherEnrollment->getKey(),
        'status' => AttendanceStatus::Present,
        'chargeable' => true,
        'recorded_at' => '2026-04-10 10:00:00',
    ]);

    Livewire::test(AttendancesRelationManager::class, [
        'ownerRecord' => $student,
        'pageClass' => ViewStudent::class,
    ])
        ->assertCanSeeTableRecords([$newestAttendance, $scienceAttendance, $olderAttendance], inOrder: true)
        ->assertCanNotSeeTableRecords([$otherStudentAttendance])
        ->assertTableFilterExists('status')
        ->assertTableFilterExists('teaching_group')
        ->filterTable('status', AttendanceStatus::Late->value)
        ->assertCanSeeTableRecords([$newestAttendance])
        ->assertCanNotSeeTableRecords([$scienceAttendance, $olderAttendance])
        ->resetTableFilters()
        ->filterTable('teaching_group', $mathGroup->getKey())
        ->assertCanSeeTableRecords([$newestAttendance, $olderAttendance], inOrder: true)
        ->assertCanNotSeeTableRecords([$scienceAttendance]);
});

it('never shows another tenant attendance in the student profile', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $tenantContext = app(TenantContext::class);
    $tenantContext->setCurrent($otherUser->tenant);

    $otherStudent = Student::factory()->create();
    $group = TeachingGroup::factory()->create();
    $enrollment = Enrollment::factory()
        ->for($otherStudent)
        ->for($group, 'teachingGroup')
        ->create();
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-05-10 09:00:00',
        'status' => 'completed',
    ]);
    $otherAttendance = Attendance::query()->create([
        'session_id' => $session->getKey(),
        'enrollment_id' => $enrollment->getKey(),
        'status' => AttendanceStatus::Present,
        'chargeable' => true,
        'recorded_at' => '2026-05-10 10:00:00',
    ]);

    $this->actingAs($user);
    $tenantContext->setCurrent($user->tenant);

    Livewire::test(AttendancesRelationManager::class, [
        'ownerRecord' => $otherStudent,
        'pageClass' => ViewStudent::class,
    ])
        ->assertCanNotSeeTableRecords([$otherAttendance])
        ->assertCountTableRecords(0);
});

it('keeps attendance visible after its enrollment is cancelled', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create();
    $group = TeachingGroup::factory()->create();
    $enrollment = Enrollment::factory()
        ->for($student)
        ->for($group, 'teachingGroup')
        ->create();
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-06-10 09:00:00',
        'status' => 'completed',
    ]);
    $attendance = Attendance::query()->create([
        'session_id' => $session->getKey(),
        'enrollment_id' => $enrollment->getKey(),
        'status' => AttendanceStatus::Present,
        'chargeable' => true,
        'recorded_at' => '2026-06-10 10:00:00',
    ]);

    app(CancelEnrollment::class)->handle($enrollment);

    Livewire::test(AttendancesRelationManager::class, [
        'ownerRecord' => $student,
        'pageClass' => ViewStudent::class,
    ])
        ->assertCanSeeTableRecords([$attendance]);
});
