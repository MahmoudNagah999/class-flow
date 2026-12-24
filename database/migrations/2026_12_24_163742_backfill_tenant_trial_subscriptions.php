<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $startsAt = now()->utc();
        $endsAt = $startsAt->copy()->addDays(7);

        DB::table('tenants')
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('subscriptions')
                    ->whereColumn('subscriptions.tenant_id', 'tenants.id');
            })
            ->select('tenants.id')
            ->chunkById(500, function ($tenants) use ($startsAt, $endsAt): void {
                DB::table('subscriptions')->insertOrIgnore(
                    $tenants->map(fn (object $tenant): array => [
                        'tenant_id' => $tenant->id,
                        'plan_id' => null,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'suspended_at' => null,
                        'created_at' => $startsAt,
                        'updated_at' => $startsAt,
                    ])->all(),
                );
            }, 'tenants.id', 'id');
    }

    /**
     * Backfilled trials are indistinguishable from trials created in the application,
     * so the backfill is intentionally not reversible.
     */
    public function down(): void
    {
        //
    }
};
