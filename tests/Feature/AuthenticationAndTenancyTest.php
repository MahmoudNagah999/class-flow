<?php

use App\Models\Concerns\BelongsToTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Filament\Auth\Pages\Login;
use Filament\Auth\Pages\Register;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

it('allows guests to access authentication pages but not the panel', function (): void {
    /** @var TestCase $this */
    $this->get('/admin/login')->assertOk();
    $this->get('/admin/register')->assertOk();
    $this->get('/admin/password-reset/request')->assertOk();
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('creates exactly one workspace for each new user', function (): void {
    $user = User::factory()->create();

    expect($user->tenant)->toBeInstanceOf(Tenant::class)
        ->and($user->tenants()->count())->toBe(1);

    $user->getEventDispatcher()->dispatch('eloquent.created: '.User::class, [$user]);

    expect($user->fresh()->tenants()->count())->toBe(1);
});

it('registers new teachers with a workspace and supports login and logout', function (): void {
    /** @var TestCase $this */
    Livewire::test(Register::class)
        ->fillForm([
            'name' => 'New Teacher',
            'email' => 'new-teacher@example.test',
            'password' => 'password123',
            'passwordConfirmation' => 'password123',
        ])
        ->call('register')
        ->assertHasNoErrors();

    $user = User::query()->where('email', 'new-teacher@example.test')->firstOrFail();

    expect($user->tenants()->count())->toBe(1);

    $this->assertAuthenticatedAs($user);

    $this->post('/admin/logout')->assertRedirect('/admin/login');
    $this->assertGuest();

    Livewire::test(Login::class)
        ->fillForm([
            'email' => $user->email,
            'password' => 'password123',
        ])
        ->call('authenticate')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

it('sets the authenticated user workspace as the request tenant context', function (): void {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk();

    expect(app(TenantContext::class)->current()?->is($user->tenant))->toBeTrue();

    $this->actingAs($otherUser)
        ->get('/admin')
        ->assertOk();

    expect(app(TenantContext::class)->current()?->is($otherUser->tenant))->toBeTrue();
});

it('rejects authenticated users without a workspace', function (): void {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $user->tenants()->detach();

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();
});

it('scopes tenant-owned records and rejects writes for another tenant', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $tenantContext = app(TenantContext::class);
    $tenantContext->setCurrent($user->tenant);
    $record = TenantScopedMembership::query()->firstOrFail();

    expect(TenantScopedMembership::query()->count())->toBe(1);
    expect(fn () => TenantScopedMembership::query()->create([
        'user_id' => $user->getKey(),
        'tenant_id' => $otherUser->tenant->getKey(),
    ]))->toThrow(AuthorizationException::class);

    $tenantContext->setCurrent($otherUser->tenant);

    expect(fn () => $record->forceFill(['tenant_id' => $otherUser->tenant->getKey()])->save())
        ->toThrow(AuthorizationException::class);
    expect(fn () => $record->delete())->toThrow(AuthorizationException::class);
});

it('prevents a user from viewing another workspace', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    expect($user->can('view', $user->tenant))->toBeTrue()
        ->and($user->can('view', $otherUser->tenant))->toBeFalse()
        ->and($user->can('update', $otherUser->tenant))->toBeFalse();
});

it('enforces one workspace membership per user in the database', function (): void {
    $user = User::factory()->create();
    $anotherTenant = Tenant::factory()->create();

    expect(fn () => $user->tenants()->attach($anotherTenant))
        ->toThrow(QueryException::class);

    expect($user->fresh()->tenants()->count())->toBe(1);
});

class TenantScopedMembership extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_users';

    protected $guarded = [];
}
