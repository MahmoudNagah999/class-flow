<?php

use App\Enums\AttendanceStatus;
use App\Enums\BillingType;
use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Enums\EnrollmentStatus;
use App\Enums\GroupType;
use App\Enums\MaterialType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleRecurrence;
use App\Enums\ScheduleStatus;
use App\Enums\SessionStatus;
use App\Enums\SessionType;
use App\Enums\StudentStatus;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

it('keeps English and Arabic translation files in sync', function (): void {
    $load = function (string $locale): array {
        /** @var array<string, list<string>> $files */
        $files = [];

        foreach (File::allFiles(lang_path($locale)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $keys = array_keys(Arr::dot((array) require $file->getPathname()));
            sort($keys);

            $files[str_replace('\\', '/', $file->getRelativePathname())] = $keys;
        }

        ksort($files);

        return $files;
    };

    expect($load('ar'))->toBe($load('en'));
});

it('returns translated enum labels in both locales', function (): void {
    $cases = [
        ...AttendanceStatus::cases(),
        ...BillingType::cases(),
        ...ChargeStatus::cases(),
        ...ChargeType::cases(),
        ...EnrollmentStatus::cases(),
        ...GroupType::cases(),
        ...MaterialType::cases(),
        ...PaymentMethod::cases(),
        ...PaymentStatus::cases(),
        ...ScheduleRecurrence::cases(),
        ...ScheduleStatus::cases(),
        ...SessionStatus::cases(),
        ...SessionType::cases(),
        ...StudentStatus::cases(),
    ];

    foreach ($cases as $case) {
        app()->setLocale('en');
        $english = $case->label();

        app()->setLocale('ar');
        $arabic = $case->label();

        expect($english)->not->toBe('')
            ->and($arabic)->not->toBe('')
            ->and($arabic)->not->toBe($english);
    }

    app()->setLocale('ar');
    expect(AttendanceStatus::Present->label())->toBe('حاضر');

    app()->setLocale('en');
    expect(AttendanceStatus::Present->label())->toBe('Present');
});

it('renders the main list and create pages in Arabic', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $this->withSession(['locale' => 'ar'])
        ->get(route('filament.app.resources.students.index'))
        ->assertOk()
        ->assertSeeText(__('app.models.student.plural', [], 'ar'))
        ->assertSeeText(__('app.fields.student_code', [], 'ar'))
        ->assertSeeText(__('app.fields.status', [], 'ar'));

    $this->withSession(['locale' => 'ar'])
        ->get(route('filament.app.resources.students.create'))
        ->assertOk()
        ->assertSeeText(__('app.sections.student_information', [], 'ar'))
        ->assertSeeText(__('app.fields.student_code', [], 'ar'))
        ->assertSeeText(__('app.fields.parent_name', [], 'ar'));
});

it('uses rtl direction for Arabic and ltr direction for English pages', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $this->withSession(['locale' => 'ar'])
        ->get(route('filament.app.resources.students.index'))
        ->assertOk()
        ->assertSee('dir="rtl"', false);

    $this->withSession(['locale' => 'en'])
        ->get(route('filament.app.resources.students.index'))
        ->assertOk()
        ->assertSee('dir="ltr"', false);
});
