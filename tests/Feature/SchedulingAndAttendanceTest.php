<?php

use App\Actions\CancelSession;
use App\Actions\GenerateSessions;
use App\Actions\RecordAttendance;
use App\Enums\AttendanceStatus;
use App\Enums\ScheduleRecurrence;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Filament\Resources\Schedules\Pages\CreateSchedule;
use App\Filament\Resources\Schedules\Pages\ListSchedules;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\Session;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('generates recurring sessions for a teaching group', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $group = TeachingGroup::query()->create([
        'name' => 'Monday Math',
        'default_billing_type' => 'per_session',
        'default_price' => 100,
    ]);
    $schedule = Schedule::query()->create([
        'teaching_group_id' => $group->getKey(),
        'recurrence' => ScheduleRecurrence::Weekly,
        'interval' => 1,
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
        'start_time' => '16:00',
        'end_time' => '17:30',
        'status' => ScheduleStatus::Active,
    ]);

    $sessions = app(GenerateSessions::class)->handle(
        $schedule,
        CarbonImmutable::parse('2026-12-31'),
    );

    expect($sessions)->toHaveCount(2)
        ->and($schedule->sessions()->count())->toBe(2);
});

it('rejects end times before or equal to the start time on save and in Filament', function (string $endTime): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();

    expect(fn () => Schedule::factory()->for($group)->create([
        'start_time' => '16:00',
        'end_time' => $endTime,
    ]))->toThrow(ValidationException::class);

    Livewire::test(CreateSchedule::class)
        ->fillForm([
            'teaching_group_id' => $group->getKey(),
            'recurrence' => ScheduleRecurrence::Weekly->value,
            'interval' => 1,
            'weekdays' => [1],
            'starts_on' => '2026-12-21',
            'ends_on' => '2026-12-31',
            'start_time' => '16:00',
            'end_time' => $endTime,
            'status' => ScheduleStatus::Active->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['end_time'])
        ->assertSeeText('The end time must be after the start time.')
        ->assertNoRedirect();

    expect(Schedule::query()->count())->toBe(0);
})->with([
    'end time before start time' => '15:59',
    'end time equal to start time' => '16:00',
]);

it('rejects an end date before the start date on save and in Filament', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();

    expect(fn () => Schedule::factory()->for($group)->create([
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-20',
    ]))->toThrow(ValidationException::class);

    Livewire::test(CreateSchedule::class)
        ->fillForm([
            'teaching_group_id' => $group->getKey(),
            'recurrence' => ScheduleRecurrence::Weekly->value,
            'interval' => 1,
            'weekdays' => [1],
            'starts_on' => '2026-12-21',
            'ends_on' => '2026-12-20',
            'start_time' => '16:00',
            'end_time' => '17:00',
            'status' => ScheduleStatus::Active->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['ends_on'])
        ->assertSeeText('The end date must be on or after the start date.')
        ->assertNoRedirect();

    expect(Schedule::query()->count())->toBe(0);
});

it('requires a weekday for a weekly schedule on save and in Filament', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();

    expect(fn () => Schedule::factory()->for($group)->create([
        'weekdays' => [],
    ]))->toThrow(ValidationException::class);

    Livewire::test(CreateSchedule::class)
        ->fillForm([
            'teaching_group_id' => $group->getKey(),
            'recurrence' => ScheduleRecurrence::Weekly->value,
            'interval' => 1,
            'weekdays' => [],
            'starts_on' => '2026-12-21',
            'ends_on' => '2026-12-31',
            'start_time' => '16:00',
            'end_time' => '17:00',
            'status' => ScheduleStatus::Active->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['weekdays'])
        ->assertSeeText('Select at least one weekday for a weekly schedule.')
        ->assertNoRedirect();

    expect(Schedule::query()->count())->toBe(0);
});

it('creates a valid schedule for its teaching group', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();

    Livewire::test(CreateSchedule::class)
        ->fillForm([
            'teaching_group_id' => $group->getKey(),
            'recurrence' => ScheduleRecurrence::Weekly->value,
            'interval' => 1,
            'weekdays' => [1, 3],
            'starts_on' => '2026-12-21',
            'ends_on' => '2026-12-31',
            'start_time' => '16:00',
            'end_time' => '17:00',
            'status' => ScheduleStatus::Active->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $schedule = Schedule::query()->firstOrFail();

    expect($schedule->teachingGroup->is($group))->toBeTrue()
        ->and($schedule->recurrence)->toBe(ScheduleRecurrence::Weekly)
        ->and($schedule->status)->toBe(ScheduleStatus::Active);
});

it('shows weekdays and effective times in the schedules table', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'weekdays' => [1, 3, 5],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
        'start_time' => '16:00',
        'end_time' => '17:00',
    ]);

    Livewire::test(ListSchedules::class)
        ->assertCanSeeTableRecords([$schedule])
        ->assertSeeText('Monday, Wednesday, Friday')
        ->assertSeeText('16:00')
        ->assertSeeText('17:00')
        ->assertSeeText('2026-12-31');
});

it('does not generate sessions for an existing invalid schedule', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();

    $scheduleId = DB::table('schedules')->insertGetId([
        'tenant_id' => $user->tenant->getKey(),
        'teaching_group_id' => $group->getKey(),
        'recurrence' => ScheduleRecurrence::Weekly->value,
        'interval' => 1,
        'weekdays' => json_encode([1]),
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
        'start_time' => '18:00',
        'end_time' => '17:00',
        'status' => ScheduleStatus::Active->value,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $schedule = Schedule::query()->findOrFail($scheduleId);

    $sessions = app(GenerateSessions::class)->handle($schedule, CarbonImmutable::parse('2026-12-31'));

    expect($sessions)->toBeEmpty()
        ->and($schedule->sessions()->count())->toBe(0);
});

it('records attendance per enrollment and session with status chargeability', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $group = TeachingGroup::query()->create([
        'name' => 'English',
        'default_billing_type' => 'per_session',
        'default_price' => 150,
    ]);
    $student = Student::query()->create([
        'name' => 'Sara Ali',
        'status' => StudentStatus::Active,
    ]);
    $enrollment = Enrollment::query()->create([
        'student_id' => $student->getKey(),
        'teaching_group_id' => $group->getKey(),
        'billing_type' => 'per_session',
        'agreed_price' => 150,
        'status' => 'active',
    ]);
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
        'status' => 'scheduled',
    ]);

    $present = app(RecordAttendance::class)->handle($session, $enrollment, AttendanceStatus::Present);

    expect($present->chargeable)->toBeTrue();

    $late = app(RecordAttendance::class)->handle($session, $enrollment, AttendanceStatus::Late);

    expect($late->chargeable)->toBeTrue();

    $absent = app(RecordAttendance::class)->handle($session, $enrollment, AttendanceStatus::Absent);

    expect($absent->chargeable)->toBeFalse()
        ->and(AttendanceStatus::Excused->isChargeable())->toBeFalse();
});

it('cancels a session', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $group = TeachingGroup::query()->create([
        'name' => 'Science',
        'default_billing_type' => 'monthly',
        'default_price' => 300,
    ]);
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 18:00:00',
        'status' => 'scheduled',
    ]);

    $cancelled = app(CancelSession::class)->handle($session);

    expect($cancelled->status->value)->toBe('cancelled')
        ->and($cancelled->cancelled_at)->not->toBeNull();
});
