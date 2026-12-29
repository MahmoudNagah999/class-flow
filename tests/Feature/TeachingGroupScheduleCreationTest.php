<?php

use App\Enums\BillingType;
use App\Enums\GroupType;
use App\Enums\ScheduleRecurrence;
use App\Enums\ScheduleStatus;
use App\Filament\Resources\TeachingGroups\Pages\CreateTeachingGroup;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function scheduledTeachingGroupFormData(array $overrides = []): array
{
    return [
        'name' => 'Scheduled Group',
        'group_type' => GroupType::Group->value,
        'default_billing_type' => BillingType::Monthly->value,
        'default_price' => 250,
        'status' => 'active',
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-31',
        'session_times' => [
            ['weekday' => 1, 'start_time' => '16:00', 'end_time' => '17:00'],
            ['weekday' => 3, 'start_time' => '18:00', 'end_time' => '19:30'],
        ],
        ...$overrides,
    ];
}

it('defaults the teaching group start date to today', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(CreateTeachingGroup::class)
        ->assertFormSet([
            'starts_on' => now(app(TenantContext::class)->timezone())->toDateString(),
        ]);
});

it('creates a teaching group with enrollments and weekly schedules from session times', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create();

    Livewire::test(CreateTeachingGroup::class)
        ->fillForm(scheduledTeachingGroupFormData([
            'students' => [$student->getKey()],
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $group = TeachingGroup::query()->where('name', 'Scheduled Group')->firstOrFail();

    expect($group->enrollments()->count())->toBe(1)
        ->and(Enrollment::query()->where('student_id', $student->getKey())->count())->toBe(1)
        ->and(Schedule::query()->where('teaching_group_id', $group->getKey())->count())->toBe(2);

    $mondaySchedule = Schedule::query()
        ->where('teaching_group_id', $group->getKey())
        ->where('weekdays', json_encode([1]))
        ->firstOrFail();
    $wednesdaySchedule = Schedule::query()
        ->where('teaching_group_id', $group->getKey())
        ->where('weekdays', json_encode([3]))
        ->firstOrFail();

    expect($mondaySchedule->recurrence)->toBe(ScheduleRecurrence::Weekly)
        ->and($mondaySchedule->interval)->toBe(1)
        ->and($mondaySchedule->weekdays)->toBe([1])
        ->and($mondaySchedule->starts_on->toDateString())->toBe('2026-12-21')
        ->and($mondaySchedule->ends_on->toDateString())->toBe('2026-12-31')
        ->and(Carbon::parse($mondaySchedule->start_time)->format('H:i'))->toBe('16:00')
        ->and(Carbon::parse($mondaySchedule->end_time)->format('H:i'))->toBe('17:00')
        ->and($mondaySchedule->status)->toBe(ScheduleStatus::Active)
        ->and($wednesdaySchedule->weekdays)->toBe([3])
        ->and(Carbon::parse($wednesdaySchedule->start_time)->format('H:i'))->toBe('18:00')
        ->and(Carbon::parse($wednesdaySchedule->end_time)->format('H:i'))->toBe('19:30');
});

it('rejects an end time that is not after the start time when creating a group', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(CreateTeachingGroup::class)
        ->fillForm(scheduledTeachingGroupFormData([
            'session_times' => [
                ['weekday' => 1, 'start_time' => '16:00', 'end_time' => '15:00'],
            ],
        ]))
        ->call('create')
        ->assertHasFormErrors(['session_times'])
        ->assertNoRedirect();

    expect(TeachingGroup::query()->count())->toBe(0)
        ->and(Schedule::query()->count())->toBe(0);
});

it('rejects duplicate or overlapping session times on the same weekday', function (array $sessionTimes): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(CreateTeachingGroup::class)
        ->fillForm(scheduledTeachingGroupFormData([
            'session_times' => $sessionTimes,
        ]))
        ->call('create')
        ->assertHasFormErrors(['session_times'])
        ->assertNoRedirect();

    expect(TeachingGroup::query()->count())->toBe(0)
        ->and(Schedule::query()->count())->toBe(0);
})->with([
    'duplicate times' => [[
        ['weekday' => 1, 'start_time' => '16:00', 'end_time' => '17:00'],
        ['weekday' => 1, 'start_time' => '16:00', 'end_time' => '17:00'],
    ]],
    'overlapping times' => [[
        ['weekday' => 1, 'start_time' => '16:00', 'end_time' => '17:30'],
        ['weekday' => 1, 'start_time' => '17:00', 'end_time' => '18:00'],
    ]],
]);

it('rejects a group end date before its start date', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(CreateTeachingGroup::class)
        ->fillForm(scheduledTeachingGroupFormData([
            'starts_on' => '2026-12-21',
            'ends_on' => '2026-12-20',
        ]))
        ->call('create')
        ->assertHasFormErrors(['ends_on'])
        ->assertNoRedirect();

    expect(TeachingGroup::query()->count())->toBe(0)
        ->and(Schedule::query()->count())->toBe(0);
});

it('rolls back the group, enrollments and schedules when a schedule cannot be created', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create();

    $event = 'eloquent.creating: '.Schedule::class;

    Event::listen($event, function (): void {
        throw new RuntimeException('Schedule creation failed.');
    });

    try {
        Livewire::test(CreateTeachingGroup::class)
            ->fillForm(scheduledTeachingGroupFormData([
                'students' => [$student->getKey()],
            ]))
            ->call('create')
            ->assertHasFormErrors(['session_times'])
            ->assertNoRedirect();
    } finally {
        Event::forget($event);
    }

    expect(TeachingGroup::query()->count())->toBe(0)
        ->and(Enrollment::query()->count())->toBe(0)
        ->and(Schedule::query()->count())->toBe(0);
});
