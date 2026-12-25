<?php

use App\Actions\ReactivateSubscription;
use App\Actions\RecordSubscriptionPayment;
use App\Enums\PaymentMethod;
use App\Filament\Widgets\AttendanceOverview;
use App\Filament\Widgets\DashboardStats;
use App\Filament\Widgets\FinancialOverview;
use App\Filament\Widgets\TodaySessions;
use App\Models\AcademicLevel;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Material;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Schedule;
use App\Models\Session;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

it('gives a teacher on trial full access to the app', function (): void {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/app')
        ->assertOk()
        ->assertSee(__('dashboard.subscription_ends_at', [
            'date' => $user->tenant->subscription->ends_at
                ->copy()
                ->setTimezone($user->tenant->timezone)
                ->translatedFormat('j F Y'),
        ]))
        ->assertDontSee(__('dashboard.subscription_expired'))
        ->assertDontSee(__('dashboard.subscription_expiring_soon'))
        ->assertSee('fi-loading-section', false)
        ->assertSee(route('filament.app.resources.students.index'), false);

    expect(filament()->getGlobalSearchProvider())->not->toBeNull()
        ->and(DashboardStats::canView())->toBeTrue()
        ->and(AttendanceOverview::canView())->toBeTrue()
        ->and(FinancialOverview::canView())->toBeTrue()
        ->and(TodaySessions::canView())->toBeTrue();

    $this->actingAs($user)
        ->get(route('filament.app.resources.students.index'))
        ->assertOk();
});

it('gives a teacher on a paid plan full access to the app', function (): void {
    /** @var TestCase $this */
    $user = teacherWithSubscription('active');

    $this->actingAs($user)
        ->get('/app')
        ->assertOk()
        ->assertDontSee(__('dashboard.subscription_expired'))
        ->assertDontSee(__('dashboard.subscription_suspended'));

    $this->actingAs($user)
        ->get(route('filament.app.resources.students.index'))
        ->assertOk();
});

it('shows the subscription end date in the tenant timezone', function (): void {
    /** @var TestCase $this */
    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00:00', 'UTC'));

    $user = teacherWithSubscription('active');
    $user->tenant->update(['timezone' => 'Asia/Riyadh']);
    $user->tenant->subscription->update([
        'ends_at' => CarbonImmutable::parse('2026-12-31 22:30:00', 'UTC'),
    ]);

    $this->actingAs($user)
        ->get('/app')
        ->assertOk()
        ->assertSee(__('dashboard.subscription_ends_at', ['date' => '1 January 2027']))
        ->assertDontSee('31 December 2026');
});

it('warns when two days or less remain on the subscription', function (): void {
    /** @var TestCase $this */
    $user = teacherWithSubscription('active');
    $user->tenant->subscription->update(['ends_at' => now()->addDays(2)]);

    $this->actingAs($user)
        ->get('/app')
        ->assertOk()
        ->assertSee(__('dashboard.subscription_expiring_soon'))
        ->assertDontSee(__('dashboard.subscription_expired'));
});

it('restricts a blocked workspace to the home page', function (string $state, string $messageKey): void {
    /** @var TestCase $this */
    $user = teacherWithSubscription($state);
    app(TenantContext::class)->setCurrent($user->tenant);

    $this->actingAs($user)
        ->get('/app')
        ->assertOk()
        ->assertSee(__($messageKey))
        ->assertSee(__('dashboard.subscription_renew_instruction'))
        ->assertDontSee(__('dashboard.active_students'))
        ->assertDontSee(__('dashboard.attendance_overview'))
        ->assertDontSee(__('dashboard.financial_overview'))
        ->assertDontSee(__('dashboard.today_sessions'))
        ->assertDontSee('fi-loading-section', false)
        ->assertDontSee(route('filament.app.resources.students.index'), false);

    expect(filament()->getGlobalSearchProvider())->toBeNull()
        ->and(DashboardStats::canView())->toBeFalse()
        ->and(AttendanceOverview::canView())->toBeFalse()
        ->and(FinancialOverview::canView())->toBeFalse()
        ->and(TodaySessions::canView())->toBeFalse();
})->with([
    'expired' => ['expired', 'dashboard.subscription_expired'],
    'suspended' => ['suspended', 'dashboard.subscription_suspended'],
    'missing' => ['missing', 'dashboard.subscription_missing'],
]);

it('blocks every resource page and download while the workspace is blocked', function (string $state): void {
    /** @var TestCase $this */
    $user = teacherWithSubscription($state);
    app(TenantContext::class)->setCurrent($user->tenant);

    $teachingGroup = TeachingGroup::factory()->create();
    $session = Session::factory()->create([
        'teaching_group_id' => $teachingGroup->getKey(),
        'schedule_id' => null,
    ]);
    $enrollment = Enrollment::factory()->create([
        'teaching_group_id' => $teachingGroup->getKey(),
    ]);

    $records = [
        'academic-levels' => AcademicLevel::factory()->create(),
        'attendances' => Attendance::factory()->create([
            'session_id' => $session->getKey(),
            'enrollment_id' => $enrollment->getKey(),
        ]),
        'charges' => Charge::factory()->create(),
        'grades' => Grade::factory()->create(),
        'materials' => Material::factory()->create(),
        'payments' => Payment::factory()->create(),
        'schedules' => Schedule::factory()->create(['teaching_group_id' => $teachingGroup->getKey()]),
        'sessions' => $session,
        'students' => Student::factory()->create(),
        'subjects' => Subject::factory()->create(),
        'teaching-groups' => $teachingGroup,
    ];

    foreach ($records as $slug => $record) {
        $urls = [
            route("filament.app.resources.{$slug}.index"),
            route("filament.app.resources.{$slug}.create"),
            route("filament.app.resources.{$slug}.edit", $record),
        ];

        foreach ($urls as $url) {
            $this->actingAs($user)->get($url)->assertRedirect('/app');
        }
    }

    $this->actingAs($user)
        ->get(route('materials.download', $records['materials']))
        ->assertForbidden();

    $this->actingAs($user)
        ->getJson(route('filament.app.resources.students.index'))
        ->assertForbidden();
})->with(['expired', 'suspended', 'missing']);

it('lets a blocked teacher log out and switch the locale', function (): void {
    /** @var TestCase $this */
    $user = teacherWithSubscription('expired');

    $this->actingAs($user)
        ->post('/locale/ar')
        ->assertRedirect();

    expect(session('locale'))->toBe('ar');

    $this->actingAs($user)
        ->post('/app/logout')
        ->assertRedirect('/app/login');

    $this->assertGuest();
});

it('allows a livewire update while the subscription is active', function (): void {
    /** @var TestCase $this */
    $user = teacherWithSubscription('active');
    app(TenantContext::class)->setCurrent($user->tenant);
    Student::factory()->create();

    $page = $this->actingAs($user)->get(route('filament.app.resources.students.index'));
    $page->assertOk();

    $this->actingAs($user)
        ->postJson(
            route('default-livewire.update'),
            livewireRefreshPayload(livewireSnapshotFromHtml((string) $page->getContent())),
            ['X-Livewire' => 'true'],
        )
        ->assertOk();
});

it('blocks a livewire action after the subscription expires', function (): void {
    /** @var TestCase $this */
    $user = teacherWithSubscription('active');
    app(TenantContext::class)->setCurrent($user->tenant);
    Student::factory()->create();

    $page = $this->actingAs($user)->get(route('filament.app.resources.students.index'));
    $page->assertOk();

    $payload = livewireRefreshPayload(livewireSnapshotFromHtml((string) $page->getContent()));

    $user->tenant->subscription->update(['ends_at' => now()->subDay()]);

    $this->actingAs($user)
        ->postJson(route('default-livewire.update'), $payload, ['X-Livewire' => 'true'])
        ->assertForbidden();
});

it('restores access when an expired subscription is renewed', function (): void {
    /** @var TestCase $this */
    $user = teacherWithSubscription('expired');

    $this->actingAs($user)
        ->get(route('filament.app.resources.students.index'))
        ->assertRedirect('/app');

    app(RecordSubscriptionPayment::class)->handle(
        subscription: $user->tenant->subscription,
        plan: Plan::factory()->create(['duration_days' => 30]),
        amount: '250.00',
        method: PaymentMethod::Cash,
    );

    $this->actingAs($user)
        ->get('/app')
        ->assertOk()
        ->assertDontSee(__('dashboard.subscription_expired'));

    $this->actingAs($user)
        ->get(route('filament.app.resources.students.index'))
        ->assertOk();
});

it('restores access when a suspended account is reactivated', function (): void {
    /** @var TestCase $this */
    $user = teacherWithSubscription('suspended');

    $this->actingAs($user)
        ->get('/app')
        ->assertOk()
        ->assertSee(__('dashboard.subscription_suspended'));

    app(ReactivateSubscription::class)->handle($user->tenant->subscription);

    $this->actingAs($user)
        ->get('/app')
        ->assertOk()
        ->assertDontSee(__('dashboard.subscription_suspended'));

    $this->actingAs($user)
        ->get(route('filament.app.resources.students.index'))
        ->assertOk();
});

it('leaves the platform panel unaffected', function (): void {
    /** @var TestCase $this */
    $platformAdmin = User::factory()->platformAdmin()->create();
    $teacher = teacherWithSubscription('expired');

    $this->actingAs($platformAdmin)
        ->get('/platform')
        ->assertOk();

    $this->actingAs($teacher)
        ->get('/platform')
        ->assertForbidden();
});

/**
 * Create a teacher whose workspace subscription is in the given state.
 *
 * @param  'trial'|'active'|'expired'|'suspended'|'missing'  $state
 */
function teacherWithSubscription(string $state): User
{
    $user = User::factory()->create();

    match ($state) {
        'trial' => null,
        'active' => $user->tenant->subscription->update([
            'plan_id' => Plan::factory()->create()->getKey(),
            'ends_at' => now()->addDays(30),
        ]),
        'expired' => $user->tenant->subscription->update(['ends_at' => now()->subDay()]),
        'suspended' => $user->tenant->subscription->update(['suspended_at' => now()]),
        'missing' => $user->tenant->subscription->delete(),
    };

    return $user;
}

/**
 * Extract the first Livewire snapshot rendered into the given HTML.
 */
function livewireSnapshotFromHtml(string $html): string
{
    preg_match('/wire:snapshot="([^"]+)"/', $html, $matches);

    if (! isset($matches[1])) {
        throw new RuntimeException('No Livewire snapshot was rendered.');
    }

    return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
}

/**
 * Build the payload of a Livewire update request that refreshes a component.
 *
 * @return array<string, mixed>
 */
function livewireRefreshPayload(string $snapshot): array
{
    return [
        'components' => [
            [
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [
                    ['path' => '', 'method' => '$refresh', 'params' => []],
                ],
            ],
        ],
    ];
}
