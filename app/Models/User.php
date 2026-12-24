<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            if ($user->is_platform_admin) {
                return;
            }

            DB::transaction(function () use ($user): void {
                $lockedUser = static::query()
                    ->lockForUpdate()
                    ->findOrFail($user->getKey());

                if ($lockedUser->is_platform_admin || $lockedUser->tenants()->exists()) {
                    return;
                }

                $tenant = Tenant::create([
                    'name' => "{$lockedUser->name}'s Workspace",
                ]);

                $lockedUser->tenants()->attach($tenant);
            });
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Tenant, $this, TenantUser>
     */
    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_users')
            ->using(TenantUser::class)
            ->withTimestamps();
    }

    /**
     * @return HasOneThrough<Tenant, TenantUser, $this>
     */
    public function tenant(): HasOneThrough
    {
        return $this->hasOneThrough(
            Tenant::class,
            TenantUser::class,
            'user_id',
            'id',
            'id',
            'tenant_id',
        );
    }

    /**
     * The subscription of the teacher's workspace, when the workspace has one.
     */
    public function subscription(): ?Subscription
    {
        return $this->tenant?->subscription;
    }

    /**
     * Determine whether the user can access the given Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'platform' => (bool) $this->is_platform_admin,
            'app' => $this->tenant()->exists(),
            default => false,
        };
    }
}
