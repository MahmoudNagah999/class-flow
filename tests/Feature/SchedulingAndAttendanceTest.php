<?php

use App\Actions\CancelEnrollment;
use App\Actions\CancelSession;
use App\Actions\CreatePerSessionCharge;
use App\Actions\GenerateSessions;
use App\Actions\RecordAttendance;
use App\Enums\AttendanceStatus;
use App\Enums\BillingType;
use App\Enums\ChargeStatus;
use App\Enums\ScheduleRecurrence;
use App\Enums\ScheduleStatus;
use App\Enums\SessionType;
use App\Enums\StudentStatus;
use App\Filament\Resources\Attendances\Pages\CreateAttendance;
use App\Filament\Resources\Attendances\Pages\EditAttendance;
use App\Filament\Resources\Schedules\Pages\CreateSchedule;
use App\Filament\Resources\Schedules\Pages\EditSchedule;
use App\Filament\Resources\Schedules\Pages\ListSchedules;
use App\Filament\Resources\Sessions\Pages\CreateSession;
use App\Filament\Resources\Sessions\Pages\EditSession;
use App\Filament\Resources\Sessions\Pages\ListSessions;
use App\Filament\Widgets\DashboardStats;
use App\Filament\Widgets\TodaySessions;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\Session;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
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
        through: CarbonImmutable::parse('2026-12-31'),
    );

    expect($sessions)->toHaveCount(2)
        ->and($sessions->first()->type)->toBe(SessionType::Regular)
        ->and($schedule->sessions()->count())->toBe(2);
});

it('generates sessions only inside the requested date range', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2027-01-31',
    ]);

    $sessions = app(GenerateSessions::class)->handle(
        $schedule,
        CarbonImmutable::parse('2026-12-23'),
        CarbonImmutable::parse('2027-01-05'),
    );

    expect($sessions)->toHaveCount(2)
        ->and($sessions->pluck('starts_at')->map(fn ($startsAt): string => $startsAt->toDateString())->all())
        ->toBe(['2026-12-28', '2027-01-04']);
});

it('clamps a requested date range to the schedule effective dates', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
    ]);

    $sessions = app(GenerateSessions::class)->handle(
        $schedule,
        CarbonImmutable::parse('2026-12-01'),
        CarbonImmutable::parse('2027-01-05'),
    );

    expect($sessions->pluck('starts_at')->map(fn ($startsAt): string => $startsAt->toDateString())->all())
        ->toBe(['2026-12-21', '2026-12-28']);
});

it('does not create duplicate sessions when generation is repeated', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
    ]);
    $from = CarbonImmutable::parse('2026-12-21');
    $through = CarbonImmutable::parse('2026-12-31');

    $firstRun = app(GenerateSessions::class)->handle($schedule, $from, $through);
    $secondRun = app(GenerateSessions::class)->handle($schedule, $from, $through);

    expect($firstRun->filter(fn (Session $session): bool => $session->wasRecentlyCreated))->toHaveCount(2)
        ->and($secondRun->filter(fn (Session $session): bool => $session->wasRecentlyCreated))->toBeEmpty()
        ->and($schedule->sessions()->count())->toBe(2);
});

it('rejects a requested through date before the from date', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
    ]);

    expect(fn () => app(GenerateSessions::class)->handle(
        $schedule,
        CarbonImmutable::parse('2026-12-28'),
        CarbonImmutable::parse('2026-12-21'),
    ))->toThrow(ValidationException::class, 'The end date must be on or after the start date.');

    expect($schedule->sessions()->count())->toBe(0);
});

it('rejects a requested through date before the default start date', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
    ]);

    expect(fn () => app(GenerateSessions::class)->handle(
        $schedule,
        through: CarbonImmutable::parse('2026-12-20'),
    ))->toThrow(ValidationException::class, 'The end date must be on or after the start date.');
});

it('stores Cairo-local schedule times as UTC on both sides of the DST change', function (): void {
    $user = User::factory()->create();
    $user->tenant->update(['timezone' => 'Africa/Cairo']);
    app(TenantContext::class)->setCurrent($user->tenant->fresh());
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'recurrence' => ScheduleRecurrence::Daily,
        'weekdays' => null,
        'starts_on' => '2026-04-23',
        'ends_on' => '2026-04-25',
        'start_time' => '16:00',
        'end_time' => '17:00',
    ]);

    app(GenerateSessions::class)->handle(
        $schedule,
        CarbonImmutable::parse('2026-04-23'),
        CarbonImmutable::parse('2026-04-25'),
    );

    expect(DB::table('class_sessions')
        ->where('schedule_id', $schedule->getKey())
        ->orderBy('starts_at')
        ->pluck('starts_at')
        ->all())->toBe([
            '2026-04-23 14:00:00',
            '2026-04-24 13:00:00',
            '2026-04-25 13:00:00',
        ]);
});

it('preserves existing session times when a schedule time changes', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
        'start_time' => '16:00',
        'end_time' => '17:00',
    ]);

    $session = app(GenerateSessions::class)
        ->handle($schedule, through: CarbonImmutable::parse('2026-12-21'))
        ->firstOrFail();
    $schedule->update([
        'start_time' => '18:00',
        'end_time' => '19:00',
    ]);
    app(GenerateSessions::class)->handle($schedule, through: CarbonImmutable::parse('2026-12-21'));

    expect($session->fresh()->starts_at->toDateTimeString())->toBe('2026-12-21 14:00:00')
        ->and($session->fresh()->ends_at->toDateTimeString())->toBe('2026-12-21 15:00:00');
});

it('preserves existing sessions when a schedule weekday changes', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
    ]);

    $session = app(GenerateSessions::class)
        ->handle($schedule, through: CarbonImmutable::parse('2026-12-21'))
        ->firstOrFail();
    $schedule->update(['weekdays' => [3]]);
    app(GenerateSessions::class)->handle($schedule, through: CarbonImmutable::parse('2026-12-23'));

    expect($session->fresh()->starts_at->toDateTimeString())->toBe('2026-12-21 14:00:00');
});

it('preserves existing sessions when a schedule teaching group changes', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $newGroup = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
    ]);

    $session = app(GenerateSessions::class)
        ->handle($schedule, CarbonImmutable::parse('2026-12-21'))
        ->firstOrFail();
    $schedule->update(['teaching_group_id' => $newGroup->getKey()]);

    expect($session->fresh()->teaching_group_id)->toBe($group->getKey());
});

it('casts session types and resolves original and replacement sessions', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create();
    $original = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'schedule_id' => $schedule->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
        'ends_at' => null,
    ]);
    $replacement = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'schedule_id' => $schedule->getKey(),
        'type' => SessionType::Makeup,
        'original_session_id' => $original->getKey(),
        'starts_at' => '2026-12-22 16:00:00',
    ]);

    expect($replacement->fresh()->type)->toBe(SessionType::Makeup)
        ->and($replacement->originalSession->is($original))->toBeTrue()
        ->and($original->replacementSessions->modelKeys())->toBe([$replacement->getKey()]);

    $original->delete();

    expect($replacement->fresh()->original_session_id)->toBeNull();
});

it('rejects session end times before or equal to their start times in the model and Filament', function (string $endTime): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();

    expect(fn () => Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
        'ends_at' => $endTime,
    ]))->toThrow(ValidationException::class);

    Livewire::test(CreateSession::class)
        ->fillForm([
            'teaching_group_id' => $group->getKey(),
            'type' => SessionType::Regular->value,
            'starts_at' => '2026-12-21 16:00:00',
            'ends_at' => $endTime,
            'status' => 'scheduled',
        ])
        ->call('create')
        ->assertHasFormErrors(['ends_at'])
        ->assertSeeText('The end time must be after the start time.')
        ->assertNoRedirect();

    expect(Session::query()->count())->toBe(0);
})->with([
    'end time before start time' => '2026-12-21 15:59:00',
    'end time equal to start time' => '2026-12-21 16:00:00',
]);

it('rejects original sessions outside the teaching group or on regular sessions', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $otherGroup = TeachingGroup::factory()->create();
    $original = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
    ]);

    expect(fn () => Session::query()->create([
        'teaching_group_id' => $otherGroup->getKey(),
        'starts_at' => '2026-12-22 16:00:00',
        'type' => SessionType::Makeup,
        'original_session_id' => $original->getKey(),
    ]))->toThrow(ValidationException::class)
        ->and(fn () => Session::query()->create([
            'teaching_group_id' => $group->getKey(),
            'starts_at' => '2026-12-22 16:00:00',
            'original_session_id' => $original->getKey(),
        ]))->toThrow(ValidationException::class);
});

it('rejects a session referencing itself as its original session', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
        'type' => SessionType::Makeup,
    ]);
    $session->original_session_id = $session->getKey();

    expect(fn () => $session->save())->toThrow(ValidationException::class);
});

it('rejects an original session from another tenant', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();

    $otherUser = User::factory()->create();
    app(TenantContext::class)->setCurrent($otherUser->tenant);
    $otherGroup = TeachingGroup::factory()->create();
    $original = Session::query()->create([
        'teaching_group_id' => $otherGroup->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
    ]);

    app(TenantContext::class)->setCurrent($user->tenant);

    expect(fn () => Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-22 16:00:00',
        'type' => SessionType::Makeup,
        'original_session_id' => $original->getKey(),
    ]))->toThrow(ValidationException::class);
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

it('generates sessions from the schedule table and edit page without crossing tenants', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
    ]);

    app(TenantContext::class)->setCurrent($otherUser->tenant);
    $otherGroup = TeachingGroup::factory()->create();
    $otherSchedule = Schedule::factory()->for($otherGroup)->create([
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
    ]);

    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(ListSchedules::class)
        ->assertCanSeeTableRecords([$schedule])
        ->assertCanNotSeeTableRecords([$otherSchedule])
        ->callAction(TestAction::make('generateSessions')->table($schedule), [
            'from' => '2026-12-21',
            'through' => '2026-12-31',
        ])
        ->assertHasNoFormErrors()
        ->assertNotified(Notification::make()
            ->title('Session generation complete')
            ->body('Created 2 new sessions.')
            ->success());

    expect($schedule->sessions()->count())->toBe(2);

    Livewire::test(EditSchedule::class, ['record' => $schedule->getRouteKey()])
        ->callAction(TestAction::make('generateSessions'), [
            'from' => '2026-12-21',
            'through' => '2026-12-31',
        ])
        ->assertHasNoFormErrors()
        ->assertNotified(Notification::make()
            ->title('Session generation complete')
            ->body('Created 0 new sessions.')
            ->success());

    app(TenantContext::class)->setCurrent($otherUser->tenant);

    expect($otherSchedule->sessions()->count())->toBe(0);
});

it('disables session generation for inactive schedules', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'status' => ScheduleStatus::Cancelled,
    ]);

    Livewire::test(ListSchedules::class)
        ->assertTableActionDisabled('generateSessions', $schedule);
});

it('displays and stores session times in the tenant timezone', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-20 12:00:00'));
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();

    Livewire::test(CreateSession::class)
        ->fillForm([
            'teaching_group_id' => $group->getKey(),
            'type' => SessionType::Regular->value,
            'starts_at' => '2026-12-21 16:00:00',
            'ends_at' => '2026-12-21 17:00:00',
            'status' => 'scheduled',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $session = Session::query()->firstOrFail();

    expect(DB::table('class_sessions')->where('id', $session->getKey())->value('starts_at'))
        ->toBe('2026-12-21 14:00:00');

    Livewire::test(ListSessions::class)
        ->assertCanSeeTableRecords([$session])
        ->assertSeeText('16:00:00');
});

it('uses the tenant day for dashboard session ranges', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $this->travelTo(CarbonImmutable::parse('2026-12-22 00:30:00'));
    $group = TeachingGroup::factory()->create();
    $todaySession = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 22:30:00',
    ]);
    $previousDaySession = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 21:59:59',
    ]);

    Livewire::test(TodaySessions::class)
        ->assertCanSeeTableRecords([$todaySession])
        ->assertCanNotSeeTableRecords([$previousDaySession])
        ->assertSeeText('00:30:00');

    Livewire::test(DashboardStats::class)
        ->assertSeeText(__('dashboard.today_sessions'))
        ->assertSeeText('1');

    $this->travelBack();
});

it('lists todays sessions in start time order regardless of creation order', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 12:00:00', 'UTC'));
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();

    $afternoonSession = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 15:00:00',
    ]);
    $morningSession = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 09:00:00',
    ]);
    $middaySession = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 12:00:00',
    ]);

    Livewire::test(TodaySessions::class)
        ->assertCanSeeTableRecords([$morningSession, $middaySession, $afternoonSession], inOrder: true);

    $this->travelBack();
});

it("does not show another tenant's sessions for today", function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 12:00:00', 'UTC'));
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 09:00:00',
    ]);

    $otherUser = User::factory()->create();
    app(TenantContext::class)->setCurrent($otherUser->tenant);
    $otherGroup = TeachingGroup::factory()->create();
    $otherSession = Session::query()->create([
        'teaching_group_id' => $otherGroup->getKey(),
        'starts_at' => '2026-12-24 10:00:00',
    ]);

    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(TodaySessions::class)
        ->assertCanSeeTableRecords([$session])
        ->assertCanNotSeeTableRecords([$otherSession]);

    $this->travelBack();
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

    $sessions = app(GenerateSessions::class)->handle(
        $schedule,
        through: CarbonImmutable::parse('2026-12-31'),
    );

    expect($sessions)->toBeEmpty()
        ->and($schedule->sessions()->count())->toBe(0);

    Livewire::test(ListSchedules::class)
        ->callAction(TestAction::make('generateSessions')->table($schedule))
        ->assertNotified(Notification::make()
            ->title('Sessions not generated')
            ->body('This schedule is invalid: The end time must be after the start time.')
            ->danger());
});

it('records attendance per enrollment and session with status chargeability', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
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

    expect($present->chargeable)->toBeTrue()
        ->and($present->marked_by)->toBe($user->getKey());

    $present->forceFill(['marked_by' => null])->saveQuietly();

    $late = app(RecordAttendance::class)->handle($session, $enrollment, AttendanceStatus::Late);

    expect($late->chargeable)->toBeTrue()
        ->and($late->marked_by)->toBe($user->getKey());

    $absent = app(RecordAttendance::class)->handle($session, $enrollment, AttendanceStatus::Absent);

    expect($absent->chargeable)->toBeFalse()
        ->and(AttendanceStatus::Excused->isChargeable())->toBeFalse();
});

it('marks all attendance statuses from the session action', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $session = Session::factory()->for($group)->create(['schedule_id' => null]);
    $enrollments = [];
    $attendanceRows = [];

    foreach (AttendanceStatus::cases() as $status) {
        $student = Student::factory()->create(['name' => $status->label()]);
        $enrollment = Enrollment::factory()->for($group)->for($student)->create([
            'agreed_price' => 150,
        ]);
        $enrollments[] = $enrollment;
        $attendanceRows[] = [
            'enrollment_id' => $enrollment->getKey(),
            'student_name' => $student->name,
            'status' => $status->value,
        ];
    }

    Livewire::test(ListSessions::class)
        ->assertTableActionVisible('markAttendance', $session)
        ->callAction(TestAction::make('markAttendance')->table($session), [
            'attendance' => $attendanceRows,
        ])
        ->assertHasNoFormErrors();

    Livewire::test(EditSession::class, ['record' => $session->getRouteKey()])
        ->assertActionVisible('markAttendance');

    expect(Attendance::query()->count())->toBe(4);

    foreach (AttendanceStatus::cases() as $index => $status) {
        $attendance = Attendance::query()
            ->where('enrollment_id', $enrollments[$index]->getKey())
            ->sole();
        $charge = Charge::query()
            ->where('attendance_id', $attendance->getKey())
            ->first();

        expect($attendance->status)->toBe($status);

        if ($status->isChargeable()) {
            expect($charge)->not->toBeNull()
                ->and($charge->amount)->toBe('150.00')
                ->and($charge->status)->toBe(ChargeStatus::Valid);
        } else {
            expect($charge)->toBeNull();
        }
    }
});

it('updates attendance without creating duplicates and preserves unchanged timestamps', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 12:00:00', 'UTC'));
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $session = Session::factory()->for($group)->create(['schedule_id' => null]);
    $firstStudent = Student::factory()->create();
    $secondStudent = Student::factory()->create();
    $firstEnrollment = Enrollment::factory()->for($group)->for($firstStudent)->create();
    $secondEnrollment = Enrollment::factory()->for($group)->for($secondStudent)->create();

    Livewire::test(ListSessions::class)
        ->callAction(TestAction::make('markAttendance')->table($session), [
            'attendance' => [
                [
                    'enrollment_id' => $firstEnrollment->getKey(),
                    'student_name' => $firstStudent->name,
                    'status' => AttendanceStatus::Present->value,
                ],
                [
                    'enrollment_id' => $secondEnrollment->getKey(),
                    'student_name' => $secondStudent->name,
                    'status' => AttendanceStatus::Present->value,
                ],
            ],
        ])
        ->assertHasNoFormErrors();

    $unchangedRecordedAt = Attendance::query()
        ->where('enrollment_id', $secondEnrollment->getKey())
        ->sole()
        ->getRawOriginal('recorded_at');

    $this->travelTo(CarbonImmutable::parse('2026-12-24 12:10:00', 'UTC'));

    Livewire::test(ListSessions::class)
        ->callAction(TestAction::make('markAttendance')->table($session), [
            'attendance' => [
                [
                    'enrollment_id' => $firstEnrollment->getKey(),
                    'student_name' => $firstStudent->name,
                    'status' => AttendanceStatus::Late->value,
                ],
                [
                    'enrollment_id' => $secondEnrollment->getKey(),
                    'student_name' => $secondStudent->name,
                    'status' => AttendanceStatus::Present->value,
                ],
            ],
        ])
        ->assertHasNoFormErrors();

    expect(Attendance::query()->count())->toBe(2)
        ->and(Attendance::query()->where('enrollment_id', $firstEnrollment->getKey())->sole()->status)
        ->toBe(AttendanceStatus::Late)
        ->and(Attendance::query()->where('enrollment_id', $firstEnrollment->getKey())->sole()->getRawOriginal('recorded_at'))
        ->toBe('2026-12-24 12:10:00')
        ->and(Attendance::query()->where('enrollment_id', $secondEnrollment->getKey())->sole()->getRawOriginal('recorded_at'))
        ->toBe($unchangedRecordedAt);

    $firstAttendance = Attendance::query()
        ->where('enrollment_id', $firstEnrollment->getKey())
        ->sole();
    $firstAttendance->save();
    $firstAttendance->save();

    expect(Charge::query()->where('attendance_id', $firstAttendance->getKey())->count())->toBe(1);

    $this->travelBack();
});

it('sets chargeable values for all attendance statuses through the session action', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $session = Session::factory()->for($group)->create(['schedule_id' => null]);
    $attendanceRows = [];

    foreach (AttendanceStatus::cases() as $status) {
        $student = Student::factory()->create();
        $enrollment = Enrollment::factory()->for($group)->for($student)->create();
        $attendanceRows[] = [
            'enrollment_id' => $enrollment->getKey(),
            'student_name' => $student->name,
            'status' => $status->value,
        ];
    }

    Livewire::test(ListSessions::class)
        ->callAction(TestAction::make('markAttendance')->table($session), [
            'attendance' => $attendanceRows,
        ])
        ->assertHasNoFormErrors();

    expect(Attendance::query()
        ->get()
        ->mapWithKeys(fn (Attendance $attendance): array => [
            $attendance->status->value => $attendance->chargeable,
        ])
        ->all())->toBe([
            AttendanceStatus::Present->value => true,
            AttendanceStatus::Late->value => true,
            AttendanceStatus::Absent->value => false,
            AttendanceStatus::Excused->value => false,
        ]);
});

it('does not create per-session charges for monthly enrollments', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()
        ->for($group)
        ->for($student)
        ->create([
            'billing_type' => BillingType::Monthly,
            'agreed_price' => 150,
        ]);
    $session = Session::factory()->for($group)->create(['schedule_id' => null]);

    Attendance::query()->create([
        'session_id' => $session->getKey(),
        'enrollment_id' => $enrollment->getKey(),
        'status' => AttendanceStatus::Present,
    ]);

    expect(Attendance::query()->count())->toBe(1)
        ->and(Charge::query()->count())->toBe(0);
});

it('records attendance without a charge when the agreed price is zero', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()
        ->for($group)
        ->for($student)
        ->create(['agreed_price' => 0]);
    $session = Session::factory()->for($group)->create(['schedule_id' => null]);

    Attendance::query()->create([
        'session_id' => $session->getKey(),
        'enrollment_id' => $enrollment->getKey(),
        'status' => AttendanceStatus::Present,
    ]);

    expect(Attendance::query()->sole()->status)->toBe(AttendanceStatus::Present)
        ->and(Charge::query()->count())->toBe(0);
});

it('does not reactivate void charges when attendance becomes chargeable', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()->for($group)->for($student)->create();
    $session = Session::factory()->for($group)->create(['schedule_id' => null]);
    $attendance = Attendance::query()->create([
        'session_id' => $session->getKey(),
        'enrollment_id' => $enrollment->getKey(),
        'status' => AttendanceStatus::Present,
    ]);
    $charge = Charge::query()->sole();
    $charge->status = ChargeStatus::Void;
    $charge->save();

    $attendance->update(['status' => AttendanceStatus::Absent]);
    $attendance->update(['status' => AttendanceStatus::Present]);

    expect($charge->fresh()->status)->toBe(ChargeStatus::Void)
        ->and(Charge::query()->count())->toBe(1);
});

it('rolls back attendance when per-session charge creation fails', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()->for($group)->for($student)->create();
    $session = Session::factory()->for($group)->create(['schedule_id' => null]);
    $chargeAction = Mockery::mock(CreatePerSessionCharge::class);
    $chargeAction->shouldReceive('handle')
        ->once()
        ->andThrow(new RuntimeException('Charge creation failed.'));
    app()->instance(CreatePerSessionCharge::class, $chargeAction);

    expect(fn () => Attendance::query()->create([
        'session_id' => $session->getKey(),
        'enrollment_id' => $enrollment->getKey(),
        'status' => AttendanceStatus::Present,
    ]))->toThrow(RuntimeException::class, 'Charge creation failed.');

    expect(Attendance::query()->count())->toBe(0)
        ->and(Charge::query()->count())->toBe(0);
});

it('skips students whose attendance status is left empty', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $session = Session::factory()->for($group)->create(['schedule_id' => null]);
    $markedStudent = Student::factory()->create();
    $unmarkedStudent = Student::factory()->create();
    $markedEnrollment = Enrollment::factory()->for($group)->for($markedStudent)->create();
    $unmarkedEnrollment = Enrollment::factory()->for($group)->for($unmarkedStudent)->create();

    Livewire::test(ListSessions::class)
        ->callAction(TestAction::make('markAttendance')->table($session), [
            'attendance' => [
                [
                    'enrollment_id' => $markedEnrollment->getKey(),
                    'student_name' => $markedStudent->name,
                    'status' => AttendanceStatus::Present->value,
                ],
                [
                    'enrollment_id' => $unmarkedEnrollment->getKey(),
                    'student_name' => $unmarkedStudent->name,
                    'status' => null,
                ],
            ],
        ])
        ->assertHasNoFormErrors();

    expect(Attendance::query()->count())->toBe(1)
        ->and(Attendance::query()->sole()->enrollment_id)->toBe($markedEnrollment->getKey());
});

it('allows updating attendance after the student enrollment is cancelled', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $session = Session::factory()->for($group)->create(['schedule_id' => null]);
    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()->for($group)->for($student)->create();

    Livewire::test(ListSessions::class)
        ->callAction(TestAction::make('markAttendance')->table($session), [
            'attendance' => [
                [
                    'enrollment_id' => $enrollment->getKey(),
                    'student_name' => $student->name,
                    'status' => AttendanceStatus::Present->value,
                ],
            ],
        ])
        ->assertHasNoFormErrors();

    app(CancelEnrollment::class)->handle($enrollment);

    Livewire::test(ListSessions::class)
        ->callAction(TestAction::make('markAttendance')->table($session), [
            'attendance' => [
                [
                    'enrollment_id' => $enrollment->getKey(),
                    'student_name' => $student->name,
                    'status' => AttendanceStatus::Excused->value,
                ],
            ],
        ])
        ->assertHasNoFormErrors();

    expect(Attendance::query()->count())->toBe(1)
        ->and(Attendance::query()->sole()->status)->toBe(AttendanceStatus::Excused);
});

it('hides attendance marking for a cancelled session', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $session = Session::factory()->for($group)->create(['schedule_id' => null]);

    app(CancelSession::class)->handle($session);

    Livewire::test(ListSessions::class)
        ->assertTableActionHidden('markAttendance', $session);

    Livewire::test(EditSession::class, ['record' => $session->getRouteKey()])
        ->assertActionHidden('markAttendance');

    expect(Attendance::query()->count())->toBe(0);
});

it('does not mark attendance for a student from another tenant', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $session = Session::factory()->for($group)->create(['schedule_id' => null]);
    $student = Student::factory()->create();
    Enrollment::factory()->for($group)->for($student)->create();

    $otherUser = User::factory()->create();
    app(TenantContext::class)->setCurrent($otherUser->tenant);
    $otherGroup = TeachingGroup::factory()->create();
    $otherSession = Session::factory()->for($otherGroup)->create(['schedule_id' => null]);
    $otherStudent = Student::factory()->create();
    $otherEnrollment = Enrollment::factory()->for($otherGroup)->for($otherStudent)->create();

    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(ListSessions::class)
        ->assertCanSeeTableRecords([$session])
        ->assertCanNotSeeTableRecords([$otherSession])
        ->callAction(TestAction::make('markAttendance')->table($session), [
            'attendance' => [
                [
                    'enrollment_id' => $otherEnrollment->getKey(),
                    'student_name' => $otherStudent->name,
                    'status' => AttendanceStatus::Present->value,
                ],
            ],
        ])
        ->assertHasFormErrors();

    expect(Attendance::query()->count())->toBe(0);
});

it('rejects attendance for an inactive enrollment', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()->for($group)->for($student)->create();
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
        'status' => 'scheduled',
    ]);

    app(CancelEnrollment::class)->handle($enrollment);

    expect(fn () => Attendance::query()->create([
        'session_id' => $session->getKey(),
        'enrollment_id' => $enrollment->getKey(),
        'status' => AttendanceStatus::Present,
    ]))->toThrow(AuthorizationException::class);
});

it('allows editing attendance history after an enrollment is cancelled', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()->for($group)->for($student)->create([
        'agreed_price' => 175,
    ]);
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
        'status' => 'scheduled',
    ]);
    $attendance = app(RecordAttendance::class)->handle($session, $enrollment, AttendanceStatus::Absent);

    app(CancelEnrollment::class)->handle($enrollment);

    Livewire::test(EditAttendance::class, ['record' => $attendance->getRouteKey()])
        ->fillForm(['status' => AttendanceStatus::Present->value])
        ->call('save')
        ->assertHasNoFormErrors();

    $charge = Charge::query()->sole();

    expect($attendance->fresh()->status)->toBe(AttendanceStatus::Present)
        ->and($charge->status)->toBe(ChargeStatus::Valid);

    Livewire::test(EditAttendance::class, ['record' => $attendance->getRouteKey()])
        ->fillForm(['status' => AttendanceStatus::Absent->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($charge->fresh()->status)->toBe(ChargeStatus::Cancelled);

    Livewire::test(EditAttendance::class, ['record' => $attendance->getRouteKey()])
        ->fillForm(['status' => AttendanceStatus::Late->value])
        ->call('save')
        ->assertHasNoFormErrors();

    $reactivatedCharge = $charge->fresh();

    expect($reactivatedCharge->status)->toBe(ChargeStatus::Valid)
        ->and($reactivatedCharge->amount)->toBe('175.00');
});

it('sets chargeability and the marker when attendance is created through the form', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()->for($group)->for($student)->create();
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
        'status' => 'scheduled',
    ]);

    Livewire::test(CreateAttendance::class)
        ->fillForm([
            'session_id' => $session->getKey(),
            'enrollment_id' => $enrollment->getKey(),
            'status' => AttendanceStatus::Present->value,
            'recorded_at' => '2026-12-21 16:00:00',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $attendance = Attendance::query()->sole();

    expect($attendance->chargeable)->toBeTrue()
        ->and($attendance->marked_by)->toBe($user->getKey())
        ->and(Charge::query()->where('attendance_id', $attendance->getKey())->sole()->amount)
        ->toBe($enrollment->agreed_price);
});

it('defaults an empty attendance timestamp to now', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 12:00:00', 'UTC'));
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()->for($group)->for($student)->create();
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
        'status' => 'scheduled',
    ]);

    Livewire::test(CreateAttendance::class)
        ->fillForm([
            'session_id' => $session->getKey(),
            'enrollment_id' => $enrollment->getKey(),
            'status' => AttendanceStatus::Absent->value,
            'recorded_at' => null,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Attendance::query()->sole()->recorded_at)->toEqual(now());

    $this->travelBack();
});

it('rejects attendance that references another tenant', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()->for($group)->for($student)->create();
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-21 16:00:00',
        'status' => 'scheduled',
    ]);
    $otherUser = User::factory()->create();
    app(TenantContext::class)->setCurrent($otherUser->tenant);

    expect(fn () => Attendance::query()->create([
        'session_id' => $session->getKey(),
        'enrollment_id' => $enrollment->getKey(),
        'status' => AttendanceStatus::Present,
    ]))->toThrow(AuthorizationException::class);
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

it('shows upcoming sessions first and orders past sessions newest first', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $this->travelTo(CarbonImmutable::parse('2026-12-24 12:00:00', 'UTC'));
    $group = TeachingGroup::factory()->create();

    $oldestPast = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 10:00:00',
    ]);
    $newestPast = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 11:59:59',
    ]);
    $atNow = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 12:00:00',
    ]);
    $nearestUpcoming = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 12:00:01',
    ]);
    $laterUpcoming = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-25 12:00:00',
    ]);

    Livewire::test(ListSessions::class)
        ->assertCanSeeTableRecords([$atNow, $nearestUpcoming, $laterUpcoming], inOrder: true)
        ->set('activeTab', 'past')
        ->assertCanSeeTableRecords([$newestPast, $oldestPast], inOrder: true)
        ->set('activeTab', 'all')
        ->assertCanSeeTableRecords([$oldestPast, $newestPast, $atNow, $nearestUpcoming, $laterUpcoming]);

    $this->travelBack();
});

it('filters sessions by teaching group', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $otherGroup = TeachingGroup::factory()->create();
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 12:00:00',
    ]);
    $otherSession = Session::query()->create([
        'teaching_group_id' => $otherGroup->getKey(),
        'starts_at' => '2026-12-24 13:00:00',
    ]);

    Livewire::test(ListSessions::class)
        ->set('activeTab', 'all')
        ->filterTable('teaching_group_id', $group)
        ->assertCanSeeTableRecords([$session])
        ->assertCanNotSeeTableRecords([$otherSession]);
});

it('filters session dates using the tenant timezone', function (): void {
    $user = User::factory()->create();
    $user->tenant->update(['timezone' => 'Africa/Cairo']);
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant->fresh());
    $group = TeachingGroup::factory()->create();
    $previousLocalDay = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-23 21:59:59',
    ]);
    $localMidnight = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-23 22:00:00',
    ]);
    $nearMidnightUtc = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-23 22:30:00',
    ]);
    $nextLocalDay = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 22:00:00',
    ]);

    Livewire::test(ListSessions::class)
        ->set('activeTab', 'all')
        ->filterTable('date_range', [
            'from' => '2026-12-24',
            'until' => '2026-12-24',
        ])
        ->assertCanSeeTableRecords([$localMidnight, $nearMidnightUtc])
        ->assertCanNotSeeTableRecords([$previousLocalDay, $nextLocalDay]);
});

it('cancels scheduled sessions through the confirmed action and preserves cancelled status on edit', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $this->travelTo(CarbonImmutable::parse('2026-12-23 12:00:00', 'UTC'));
    $group = TeachingGroup::factory()->create();
    $scheduledSession = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 14:00:00',
        'ends_at' => '2026-12-24 15:00:00',
        'status' => 'scheduled',
    ]);
    $completedSession = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-25 14:00:00',
        'ends_at' => '2026-12-25 15:00:00',
        'status' => 'completed',
    ]);

    Livewire::test(CreateSession::class)
        ->fillForm([
            'teaching_group_id' => $group->getKey(),
            'type' => SessionType::Regular->value,
            'starts_at' => '2026-12-26 16:00:00',
            'ends_at' => '2026-12-26 17:00:00',
            'status' => 'cancelled',
        ])
        ->call('create')
        ->assertHasFormErrors(['status']);

    Livewire::test(ListSessions::class)
        ->assertTableActionVisible('cancel', $scheduledSession)
        ->assertTableActionHidden('cancel', $completedSession)
        ->callAction(TestAction::make('cancel')->table($scheduledSession))
        ->assertTableActionHidden('cancel', $scheduledSession);

    $cancelledAt = $scheduledSession->fresh()->cancelled_at;

    expect($scheduledSession->fresh()->status->value)->toBe('cancelled')
        ->and($cancelledAt)->not->toBeNull();

    Livewire::test(EditSession::class, ['record' => $scheduledSession->getRouteKey()])
        ->fillForm([
            'starts_at' => '2026-12-24 16:00:00',
            'ends_at' => '2026-12-24 17:00:00',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $updatedSession = $scheduledSession->fresh();

    expect($updatedSession->status->value)->toBe('cancelled')
        ->and($updatedSession->cancelled_at)->toEqual($cancelledAt);

    $this->travelBack();
});

it('does not show sessions from another tenant', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $session = Session::query()->create([
        'teaching_group_id' => $group->getKey(),
        'starts_at' => '2026-12-24 14:00:00',
    ]);

    $otherUser = User::factory()->create();
    app(TenantContext::class)->setCurrent($otherUser->tenant);
    $otherGroup = TeachingGroup::factory()->create();
    $otherSession = Session::query()->create([
        'teaching_group_id' => $otherGroup->getKey(),
        'starts_at' => '2026-12-24 15:00:00',
    ]);

    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(ListSessions::class)
        ->set('activeTab', 'all')
        ->assertCanSeeTableRecords([$session])
        ->assertCanNotSeeTableRecords([$otherSession]);
});
