<?php

use App\Enums\MaterialType;
use App\Filament\Resources\Materials\Pages\CreateMaterial;
use App\Filament\Resources\Materials\Pages\EditMaterial;
use App\Filament\Resources\Materials\Pages\ListMaterials;
use App\Models\Material;
use App\Models\Session;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

it('creates a link material owned by the current tenant', function (): void {
    /** @var TestCase $this */
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);
    $this->actingAs($user);

    $material = Material::query()->create([
        'title' => 'Algebra worksheet',
        'description' => 'Practice exercises',
        'type' => MaterialType::Link,
        'external_url' => 'https://example.test/algebra',
    ]);

    expect($material->tenant_id)->toBe($user->tenant->getKey())
        ->and($material->uploaded_by)->toBe($user->getKey())
        ->and($material->type)->toBe(MaterialType::Link);
});

it('stores uploaded files and allows only the owning tenant to download them', function (): void {
    /** @var TestCase $this */
    Storage::fake('materials');

    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $tenantContext = app(TenantContext::class);
    $tenantContext->setCurrent($user->tenant);
    $this->actingAs($user);

    $uploadedFile = UploadedFile::fake()->create('lesson.pdf', 100, 'application/pdf');
    $path = $uploadedFile->store('tenants/'.$user->tenant->getKey(), 'materials');

    $material = Material::query()->create([
        'title' => 'Lesson PDF',
        'type' => MaterialType::File,
        'file_path' => $path,
    ]);

    Storage::disk('materials')->assertExists($path);

    expect(route('materials.download', $material))
        ->toBe(url("/app/materials/{$material->getKey()}/download"));

    app()->forgetScopedInstances();

    $this->get(route('materials.download', $material))->assertDownload(basename($path));

    $this->actingAs($otherUser);
    app()->forgetScopedInstances();

    $this->get(route('materials.download', $material))->assertNotFound();
});

it('rejects guests from downloading materials', function (): void {
    /** @var TestCase $this */
    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $material = Material::query()->create([
        'title' => 'Lesson PDF',
        'type' => MaterialType::File,
        'file_path' => 'tenants/'.$user->tenant->getKey().'/lesson.pdf',
    ]);

    app()->forgetScopedInstances();

    $this->getJson(route('materials.download', $material))->assertUnauthorized();
});

it('assigns materials once to same-tenant groups and sessions', function (): void {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $tenantContext = app(TenantContext::class);
    $tenantContext->setCurrent($user->tenant);
    $this->actingAs($user);

    $material = Material::factory()->create();
    $group = TeachingGroup::factory()->create();
    $session = Session::factory()->create([
        'teaching_group_id' => $group->getKey(),
        'schedule_id' => null,
    ]);

    $material->assignToTeachingGroup($group);
    $material->assignToTeachingGroup($group);
    $material->assignToSession($session);
    $material->assignToSession($session);

    expect($material->teachingGroups()->count())->toBe(1)
        ->and($material->sessions()->count())->toBe(1);
});

it('rejects assignments to groups and sessions from another tenant', function (): void {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $tenantContext = app(TenantContext::class);
    $tenantContext->setCurrent($user->tenant);
    $this->actingAs($user);

    $material = Material::factory()->create();

    $tenantContext->setCurrent($otherUser->tenant);
    $otherGroup = TeachingGroup::factory()->create();
    $otherSession = Session::factory()->create([
        'teaching_group_id' => $otherGroup->getKey(),
        'schedule_id' => null,
    ]);
    $tenantContext->setCurrent($user->tenant);

    expect(fn () => $material->assignToTeachingGroup($otherGroup))
        ->toThrow(AuthorizationException::class);
    expect(fn () => $material->assignToSession($otherSession))
        ->toThrow(AuthorizationException::class);
});

it('creates a file material with groups and sessions from the form', function (): void {
    /** @var TestCase $this */
    Storage::fake('materials');

    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $group = TeachingGroup::factory()->create();
    $otherGroup = TeachingGroup::factory()->create();
    $session = Session::factory()->create([
        'teaching_group_id' => $group->getKey(),
        'schedule_id' => null,
    ]);
    $otherSession = Session::factory()->create([
        'teaching_group_id' => $otherGroup->getKey(),
        'schedule_id' => null,
    ]);

    Livewire::test(CreateMaterial::class)
        ->fillForm([
            'title' => 'Lesson PDF',
            'description' => 'Practice exercises',
            'type' => MaterialType::File->value,
            'file_path' => UploadedFile::fake()->create('lesson.pdf', 100, 'application/pdf'),
            'teachingGroups' => [$group->getKey(), $otherGroup->getKey()],
            'sessions' => [$session->getKey(), $otherSession->getKey()],
            'is_archived' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $material = Material::query()->firstOrFail();

    expect($material->tenant_id)->toBe($user->tenant->getKey())
        ->and($material->type)->toBe(MaterialType::File)
        ->and($material->file_path)->not->toBeNull()
        ->and($material->is_archived)->toBeFalse()
        ->and($material->teachingGroups()->pluck('teaching_groups.id')->all())
        ->toEqualCanonicalizing([$group->getKey(), $otherGroup->getKey()])
        ->and($material->sessions()->pluck('class_sessions.id')->all())
        ->toEqualCanonicalizing([$session->getKey(), $otherSession->getKey()]);

    Storage::disk('materials')->assertExists((string) $material->file_path);

    expect(DB::table('material_teaching_group')
        ->where('material_id', $material->getKey())
        ->pluck('tenant_id')
        ->unique()
        ->values()
        ->all())->toBe([$user->tenant->getKey()])
        ->and(DB::table('material_session')
            ->where('material_id', $material->getKey())
            ->pluck('tenant_id')
            ->unique()
            ->values()
            ->all())->toBe([$user->tenant->getKey()]);
});

it('updates a file material with groups and sessions from the form', function (): void {
    /** @var TestCase $this */
    Storage::fake('materials');

    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $group = TeachingGroup::factory()->create();
    $replacementGroup = TeachingGroup::factory()->create();
    $session = Session::factory()->create([
        'teaching_group_id' => $group->getKey(),
        'schedule_id' => null,
    ]);
    $replacementSession = Session::factory()->create([
        'teaching_group_id' => $replacementGroup->getKey(),
        'schedule_id' => null,
    ]);

    $path = 'tenants/'.$user->tenant->getKey().'/lesson.pdf';
    Storage::disk('materials')->put($path, 'lesson contents');

    $material = Material::query()->create([
        'title' => 'Original lesson',
        'type' => MaterialType::File,
        'file_path' => $path,
    ]);
    $material->assignToTeachingGroup($group);
    $material->assignToSession($session);

    Livewire::test(EditMaterial::class, ['record' => $material->getRouteKey()])
        ->fillForm([
            'title' => 'Updated lesson',
            'teachingGroups' => [$replacementGroup->getKey()],
            'sessions' => [$replacementSession->getKey()],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $material->refresh();

    expect($material->title)->toBe('Updated lesson')
        ->and($material->teachingGroups()->pluck('teaching_groups.id')->all())
        ->toBe([$replacementGroup->getKey()])
        ->and($material->sessions()->pluck('class_sessions.id')->all())
        ->toBe([$replacementSession->getKey()])
        ->and(DB::table('material_teaching_group')
            ->where('material_id', $material->getKey())
            ->pluck('tenant_id')
            ->unique()
            ->values()
            ->all())->toBe([$user->tenant->getKey()])
        ->and(DB::table('material_session')
            ->where('material_id', $material->getKey())
            ->pluck('tenant_id')
            ->unique()
            ->values()
            ->all())->toBe([$user->tenant->getKey()]);
});

it('rejects uploading a material with an unsupported file type', function (): void {
    /** @var TestCase $this */
    Storage::fake('materials');

    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(CreateMaterial::class)
        ->fillForm([
            'title' => 'Unsupported file',
            'type' => MaterialType::File->value,
            'file_path' => UploadedFile::fake()->create('script.exe', 10, 'application/x-msdownload'),
        ])
        ->call('create')
        ->assertHasFormErrors(['file_path']);

    expect(Material::query()->count())->toBe(0);
});

it('rejects uploading a material larger than the size limit', function (): void {
    /** @var TestCase $this */
    Storage::fake('materials');
    config(['livewire.temporary_file_upload.rules' => ['file', 'max:30720']]);

    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    Livewire::test(CreateMaterial::class)
        ->fillForm([
            'title' => 'Oversized file',
            'type' => MaterialType::File->value,
            'file_path' => UploadedFile::fake()->create('lesson.pdf', 20481, 'application/pdf'),
        ])
        ->call('create')
        ->assertHasFormErrors(['file_path']);

    expect(Material::query()->count())->toBe(0);
});

it('filters materials by archived state', function (): void {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    $active = Material::factory()->create(['is_archived' => false]);
    $archived = Material::factory()->create(['is_archived' => true]);

    Livewire::test(ListMaterials::class)
        ->assertCanSeeTableRecords([$active, $archived])
        ->filterTable('is_archived', true)
        ->assertCanSeeTableRecords([$archived])
        ->assertCanNotSeeTableRecords([$active])
        ->resetTableFilters()
        ->filterTable('is_archived', false)
        ->assertCanSeeTableRecords([$active])
        ->assertCanNotSeeTableRecords([$archived]);
});
