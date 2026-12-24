<?php

use App\Actions\GenerateSessions;
use App\Models\Schedule;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('converts existing local session times to UTC and sets the tenant timezone', function (): void {
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $group = TeachingGroup::factory()->create();
    $schedule = Schedule::factory()->for($group)->create([
        'weekdays' => [1],
        'starts_on' => '2026-12-21',
        'ends_on' => '2026-12-21',
        'start_time' => '16:00',
        'end_time' => '17:00',
    ]);

    $sessionId = DB::table('class_sessions')->insertGetId([
        'tenant_id' => $user->tenant->getKey(),
        'teaching_group_id' => $group->getKey(),
        'schedule_id' => $schedule->getKey(),
        'starts_at' => '2026-12-21 14:00:00',
        'ends_at' => '2026-12-21 15:00:00',
        'status' => 'scheduled',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $migration = require database_path(
        'migrations/2026_12_23_223326_add_timezone_to_tenants_and_convert_session_times.php',
    );

    $migration->down();

    expect(Schema::hasColumn('tenants', 'timezone'))->toBeFalse()
        ->and(DB::table('class_sessions')->where('id', $sessionId)->value('starts_at'))
        ->toBe('2026-12-21 16:00:00');

    $migration->up();

    $sessions = app(GenerateSessions::class)->handle(
        $schedule,
        through: CarbonImmutable::parse('2026-12-21'),
    );

    expect(Schema::hasColumn('tenants', 'timezone'))->toBeTrue()
        ->and(DB::table('tenants')->where('id', $user->tenant->getKey())->value('timezone'))
        ->toBe('Africa/Cairo')
        ->and(DB::table('class_sessions')->where('id', $sessionId)->value('starts_at'))
        ->toBe('2026-12-21 14:00:00')
        ->and(DB::table('class_sessions')->where('id', $sessionId)->value('ends_at'))
        ->toBe('2026-12-21 15:00:00')
        ->and($sessions->filter(fn ($session): bool => $session->wasRecentlyCreated))
        ->toBeEmpty()
        ->and($schedule->sessions()->count())
        ->toBe(1);
});
