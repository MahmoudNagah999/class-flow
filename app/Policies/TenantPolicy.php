<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tenant()->exists();
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $this->belongsToTenant($user, $tenant);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $this->belongsToTenant($user, $tenant);
    }

    public function delete(User $user, Tenant $tenant): bool
    {
        return $this->belongsToTenant($user, $tenant);
    }

    private function belongsToTenant(User $user, Tenant $tenant): bool
    {
        return $user->tenants()->whereKey($tenant->getKey())->exists();
    }
}
