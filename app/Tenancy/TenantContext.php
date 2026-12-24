<?php

namespace App\Tenancy;

use App\Models\Tenant;

class TenantContext
{
    private ?Tenant $currentTenant = null;

    public function current(): ?Tenant
    {
        return $this->currentTenant;
    }

    public function timezone(): string
    {
        $tenant = $this->currentTenant;

        if ($tenant === null) {
            return (string) config('app.timezone');
        }

        return $tenant->timezone;
    }

    public function setCurrent(Tenant $tenant): void
    {
        $this->currentTenant = $tenant;
    }
}
