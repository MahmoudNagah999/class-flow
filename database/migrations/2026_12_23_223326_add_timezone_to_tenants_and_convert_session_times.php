<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('timezone')->default('Africa/Cairo');
        });

        $this->convertSessionTimesToUtc();
    }

    public function down(): void
    {
        $this->convertSessionTimesToTenantTime();

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn('timezone');
        });
    }

    private function convertSessionTimesToUtc(): void
    {
        DB::table('class_sessions')
            ->join('tenants', 'tenants.id', '=', 'class_sessions.tenant_id')
            ->select([
                'class_sessions.id',
                'class_sessions.starts_at',
                'class_sessions.ends_at',
                'tenants.timezone',
            ])
            ->chunkById(500, function ($sessions): void {
                foreach ($sessions as $session) {
                    DB::table('class_sessions')
                        ->where('id', $session->id)
                        ->update([
                            'starts_at' => $this->toUtc($session->starts_at, $session->timezone),
                            'ends_at' => $session->ends_at === null
                                ? null
                                : $this->toUtc($session->ends_at, $session->timezone),
                        ]);
                }
            }, 'class_sessions.id', 'id');
    }

    private function convertSessionTimesToTenantTime(): void
    {
        DB::table('class_sessions')
            ->join('tenants', 'tenants.id', '=', 'class_sessions.tenant_id')
            ->select([
                'class_sessions.id',
                'class_sessions.starts_at',
                'class_sessions.ends_at',
                'tenants.timezone',
            ])
            ->chunkById(500, function ($sessions): void {
                foreach ($sessions as $session) {
                    DB::table('class_sessions')
                        ->where('id', $session->id)
                        ->update([
                            'starts_at' => $this->toTenantTime($session->starts_at, $session->timezone),
                            'ends_at' => $session->ends_at === null
                                ? null
                                : $this->toTenantTime($session->ends_at, $session->timezone),
                        ]);
                }
            }, 'class_sessions.id', 'id');
    }

    private function toUtc(string $dateTime, string $timezone): string
    {
        return (new DateTimeImmutable($dateTime, new DateTimeZone($timezone)))
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }

    private function toTenantTime(string $dateTime, string $timezone): string
    {
        return (new DateTimeImmutable($dateTime, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone($timezone))
            ->format('Y-m-d H:i:s');
    }
};
