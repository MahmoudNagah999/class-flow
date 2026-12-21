<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenant_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id']);
            $table->unique('user_id');
        });

        DB::transaction(function (): void {
            DB::table('users')->orderBy('id')->each(function (object $user): void {
                $now = now();
                $tenantId = DB::table('tenants')->insertGetId([
                    'name' => "{$user->name}'s Workspace",
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('tenant_users')->insert([
                    'tenant_id' => $tenantId,
                    'user_id' => $user->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenant_users');
    }
};
