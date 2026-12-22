<?php

use App\Actions\CancelSession;
use App\Actions\GenerateSessions;
use App\Actions\RecordAttendance;
use App\Enums\AttendanceStatus;
use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\Session;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
        'recurrence' => 'weekly',
        'interval' => 1,
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
        'start_time' => '16:00',
        'end_time' => '17:30',
        'status' => 'active',
    ]);

    $sessions = app(GenerateSessions::class)->handle(
        $schedule,
        CarbonImmutable::parse('2026-12-31'),
    );

    expect($sessions)->toHaveCount(2)
        ->and($schedule->sessions()->count())->toBe(2);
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
