<?php

use App\Models\AcademicLevel;
use App\Models\Grade;
use App\Models\Subject;
use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\SubjectSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shares subjects globally across tenants', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $context = app(TenantContext::class);
    $context->setCurrent($user->tenant);

    $subject = Subject::query()->create([
        'name_ar' => 'الرياضيات',
        'name_en' => 'Mathematics',
    ]);

    expect(Subject::query()->count())->toBe(1);

    $context->setCurrent($otherUser->tenant);

    expect(Subject::query()->count())->toBe(1)
        ->and($subject->update(['name_en' => 'Math']))->toBeTrue();
});

it('prevents duplicate global subjects', function (): void {
    Subject::query()->create([
        'name_ar' => 'الرياضيات',
        'name_en' => 'Mathematics',
    ]);

    expect(fn () => Subject::query()->create([
        'name_ar' => 'الرياضيات',
        'name_en' => 'Mathematics',
    ]))->toThrow(QueryException::class);
});

it('seeds the global subjects idempotently', function (): void {
    Subject::query()->create([
        'name_ar' => 'الرياضيات',
        'name_en' => 'Math',
    ]);

    $this->seed(SubjectSeeder::class);
    $this->seed(SubjectSeeder::class);

    expect(Subject::query()->count())->toBe(15)
        ->and(Subject::query()
            ->orderBy('name_en')
            ->pluck('name_ar', 'name_en')
            ->all())->toBe([
                'Arabic' => 'اللغة العربية',
                'Biology' => 'الأحياء',
                'Chemistry' => 'الكيمياء',
                'Computer Science' => 'الحاسب الآلي',
                'English' => 'اللغة الإنجليزية',
                'French' => 'اللغة الفرنسية',
                'Geography' => 'الجغرافيا',
                'German' => 'اللغة الألمانية',
                'History' => 'التاريخ',
                'Mathematics' => 'الرياضيات',
                'Philosophy and Logic' => 'الفلسفة والمنطق',
                'Physics' => 'الفيزياء',
                'Psychology and Sociology' => 'علم النفس والاجتماع',
                'Science' => 'العلوم',
                'Social Studies' => 'الدراسات الاجتماعية',
            ]);
});

it('shares academic levels and grades globally across tenants', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $context = app(TenantContext::class);
    $context->setCurrent($user->tenant);

    $level = AcademicLevel::factory()->create([
        'name_ar' => 'ثانوي',
        'name_en' => 'Secondary',
        'sort_order' => 3,
    ]);
    $grade = Grade::query()->create([
        'academic_level_id' => $level->getKey(),
        'name_ar' => 'أولى ثانوي',
        'name_en' => 'Secondary 1',
        'sort_order' => 1,
    ]);

    expect(AcademicLevel::query()->count())->toBe(1)
        ->and(Grade::query()->count())->toBe(1);

    $context->setCurrent($otherUser->tenant);

    expect(AcademicLevel::query()->count())->toBe(1)
        ->and(Grade::query()->count())->toBe(1)
        ->and($grade->update(['name_en' => 'Secondary One']))->toBeTrue();
});

it('prevents duplicate global grades within one academic level', function (): void {
    $level = AcademicLevel::factory()->create();
    Grade::query()->create([
        'academic_level_id' => $level->getKey(),
        'name_ar' => 'أولى ابتدائي',
        'name_en' => 'Primary 1',
        'sort_order' => 1,
    ]);

    expect(fn () => Grade::query()->create([
        'academic_level_id' => $level->getKey(),
        'name_ar' => 'أولى ابتدائي',
        'name_en' => 'Primary 1',
        'sort_order' => 1,
    ]))->toThrow(QueryException::class);
});

it('seeds the global academic structure idempotently and in school order', function (): void {
    $this->seed(AcademicStructureSeeder::class);
    $this->seed(AcademicStructureSeeder::class);

    expect(AcademicLevel::query()->orderBy('sort_order')->get(['name_ar', 'name_en'])->toArray())
        ->toBe([
            ['name_ar' => 'ابتدائي', 'name_en' => 'Primary'],
            ['name_ar' => 'إعدادي', 'name_en' => 'Preparatory'],
            ['name_ar' => 'ثانوي', 'name_en' => 'Secondary'],
        ])
        ->and(Grade::query()->count())->toBe(12);

    expect(Grade::query()
        ->with('academicLevel')
        ->orderBy('academic_level_id')
        ->orderBy('sort_order')
        ->get()
        ->map(fn (Grade $grade): array => [$grade->name_ar, $grade->name_en])
        ->all())->toBe([
            ['أولى ابتدائي', 'Primary 1'],
            ['تانية ابتدائي', 'Primary 2'],
            ['تالتة ابتدائي', 'Primary 3'],
            ['رابعة ابتدائي', 'Primary 4'],
            ['خامسة ابتدائي', 'Primary 5'],
            ['سادسة ابتدائي', 'Primary 6'],
            ['أولى إعدادي', 'Preparatory 1'],
            ['تانية إعدادي', 'Preparatory 2'],
            ['تالتة إعدادي', 'Preparatory 3'],
            ['أولى ثانوي', 'Secondary 1'],
            ['تانية ثانوي', 'Secondary 2'],
            ['تالتة ثانوي', 'Secondary 3'],
        ]);
});
