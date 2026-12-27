<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            $tenant = app(TenantContext::class)->current();

            if ($tenant === null) {
                throw new AuthorizationException(__('app.messages.errors.current_tenant_create'));
            }

            $tenantId = $model->getAttribute('tenant_id');

            if ($tenantId !== null && (string) $tenantId !== (string) $tenant->getKey()) {
                throw new AuthorizationException(__('app.messages.errors.records_create_other_tenant'));
            }

            $model->setAttribute('tenant_id', $tenant->getKey());
        });

        static::saving(function (Model $model): void {
            self::assertCurrentTenantOwns($model);
        });

        static::deleting(function (Model $model): void {
            self::assertCurrentTenantOwns($model);
        });
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    private static function assertCurrentTenantOwns(Model $model): void
    {
        $tenant = app(TenantContext::class)->current();

        if (! $model->exists) {
            if ($tenant === null) {
                throw new AuthorizationException(__('app.messages.errors.current_tenant_save'));
            }

            return;
        }

        $tenantId = $tenant?->getKey();
        $recordTenantId = $model->getAttribute('tenant_id');
        $originalTenantId = $model->getRawOriginal('tenant_id');

        if (
            $tenantId === null
            || (string) $recordTenantId !== (string) $tenantId
            || (string) $originalTenantId !== (string) $tenantId
        ) {
            throw new AuthorizationException(__('app.messages.errors.record_tenant'));
        }
    }
}
