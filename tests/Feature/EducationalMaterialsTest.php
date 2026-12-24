<?php

use App\Enums\MaterialType;
use App\Models\Material;
use App\Models\Session;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    $this->get(route('materials.download', $material))->assertDownload(basename($path));

    $tenantContext->setCurrent($otherUser->tenant);
    $this->actingAs($otherUser);

    $this->get(route('materials.download', $material))->assertNotFound();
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
