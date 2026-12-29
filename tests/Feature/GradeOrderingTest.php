<?php

use App\Filament\Platform\Resources\Grades\Pages\ListGrades;
use App\Filament\Resources\TeachingGroups\Pages\CreateTeachingGroup;
use App\Filament\Resources\TeachingGroups\Pages\ListTeachingGroups;
use App\Models\AcademicLevel;
use App\Models\Grade;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Seeders\AcademicStructureSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('orders grades by academic level school order then grade order', function (): void {
    $this->seed(AcademicStructureSeeder::class);

    expect(Grade::query()->inSchoolOrder()->pluck('name_en')->all())->toBe([
        'Primary 1',
        'Primary 2',
        'Primary 3',
        'Primary 4',
        'Primary 5',
        'Primary 6',
        'Preparatory 1',
        'Preparatory 2',
        'Preparatory 3',
        'Secondary 1',
        'Secondary 2',
        'Secondary 3',
    ]);
});

it('lists and sorts platform grades in school order rather than by name', function (): void {
    $admin = User::factory()->platformAdmin()->create();
    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('platform'));

    $primary = AcademicLevel::factory()->create([
        'name_ar' => 'ابتدائي',
        'name_en' => 'Primary',
        'sort_order' => 1,
    ]);
    $secondary = AcademicLevel::factory()->create([
        'name_ar' => 'ثانوي',
        'name_en' => 'Secondary',
        'sort_order' => 3,
    ]);

    $gradeAlpha = Grade::query()->create([
        'academic_level_id' => $primary->getKey(),
        'name_ar' => 'ألف',
        'name_en' => 'Alpha',
        'sort_order' => 1,
    ]);
    $gradeZeta = Grade::query()->create([
        'academic_level_id' => $primary->getKey(),
        'name_ar' => 'زيتا',
        'name_en' => 'Zeta',
        'sort_order' => 2,
    ]);
    $gradeBeta = Grade::query()->create([
        'academic_level_id' => $secondary->getKey(),
        'name_ar' => 'بيتا',
        'name_en' => 'Beta',
        'sort_order' => 1,
    ]);

    Livewire::test(ListGrades::class)
        ->assertCanSeeTableRecords([$gradeAlpha, $gradeZeta, $gradeBeta], inOrder: true)
        ->sortTable('name_en', 'asc')
        ->assertCanSeeTableRecords([$gradeAlpha, $gradeZeta, $gradeBeta], inOrder: true);
});

it('orders teaching group grade options in school order', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $primary = AcademicLevel::factory()->create([
        'name_ar' => 'ابتدائي',
        'name_en' => 'Primary',
        'sort_order' => 1,
    ]);
    $secondary = AcademicLevel::factory()->create([
        'name_ar' => 'ثانوي',
        'name_en' => 'Secondary',
        'sort_order' => 3,
    ]);

    $gradeAlpha = Grade::query()->create([
        'academic_level_id' => $primary->getKey(),
        'name_ar' => 'ألف',
        'name_en' => 'Alpha',
        'sort_order' => 1,
    ]);
    $gradeZeta = Grade::query()->create([
        'academic_level_id' => $primary->getKey(),
        'name_ar' => 'زيتا',
        'name_en' => 'Zeta',
        'sort_order' => 2,
    ]);
    $gradeBeta = Grade::query()->create([
        'academic_level_id' => $secondary->getKey(),
        'name_ar' => 'بيتا',
        'name_en' => 'Beta',
        'sort_order' => 1,
    ]);

    $expectedKeys = [$gradeAlpha->getKey(), $gradeZeta->getKey(), $gradeBeta->getKey()];

    Livewire::test(CreateTeachingGroup::class)
        ->assertFormFieldExists(
            'grade_id',
            'form',
            fn (Select $field): bool => array_keys($field->getOptions()) === $expectedKeys,
        );
});

it('sorts teaching groups by the school order of their grade, not its name', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);
    app()->setLocale('en');

    $primary = AcademicLevel::factory()->create([
        'name_ar' => 'ابتدائي',
        'name_en' => 'Primary',
        'sort_order' => 1,
    ]);
    $secondary = AcademicLevel::factory()->create([
        'name_ar' => 'ثانوي',
        'name_en' => 'Secondary',
        'sort_order' => 3,
    ]);

    $gradeAlpha = Grade::query()->create([
        'academic_level_id' => $primary->getKey(),
        'name_ar' => 'ألف',
        'name_en' => 'Alpha',
        'sort_order' => 1,
    ]);
    $gradeZeta = Grade::query()->create([
        'academic_level_id' => $primary->getKey(),
        'name_ar' => 'زيتا',
        'name_en' => 'Zeta',
        'sort_order' => 2,
    ]);
    $gradeBeta = Grade::query()->create([
        'academic_level_id' => $secondary->getKey(),
        'name_ar' => 'بيتا',
        'name_en' => 'Beta',
        'sort_order' => 1,
    ]);

    $groupAlpha = TeachingGroup::factory()->create([
        'name' => 'Group Alpha',
        'grade_id' => $gradeAlpha->getKey(),
    ]);
    $groupZeta = TeachingGroup::factory()->create([
        'name' => 'Group Zeta',
        'grade_id' => $gradeZeta->getKey(),
    ]);
    $groupBeta = TeachingGroup::factory()->create([
        'name' => 'Group Beta',
        'grade_id' => $gradeBeta->getKey(),
    ]);

    Livewire::test(ListTeachingGroups::class)
        ->sortTable('grade.name_en', 'asc')
        ->assertCanSeeTableRecords([$groupAlpha, $groupZeta, $groupBeta], inOrder: true);
});
