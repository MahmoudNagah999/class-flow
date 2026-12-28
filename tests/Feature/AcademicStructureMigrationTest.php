<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

it('merges duplicate tenant academic structures and keeps every teaching group', function (): void {
    $originalConnection = DB::getDefaultConnection();

    config([
        'database.connections.migration_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);

    DB::purge('migration_test');
    DB::setDefaultConnection('migration_test');

    try {
        $this->artisan('migrate', [
            '--database' => 'migration_test',
            '--path' => [
                database_path('migrations/2026_12_21_105051_create_tenants_table.php'),
                database_path('migrations/2026_12_21_114950_create_subjects_table.php'),
                database_path('migrations/2026_12_21_114954_create_academic_levels_table.php'),
                database_path('migrations/2026_12_21_114957_create_grades_table.php'),
                database_path('migrations/2026_12_21_131724_create_teaching_groups_table.php'),
            ],
            '--realpath' => true,
        ])->assertSuccessful();

        $now = now();

        $tenantA = DB::table('tenants')->insertGetId([
            'name' => 'Tenant A',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $tenantB = DB::table('tenants')->insertGetId([
            'name' => 'Tenant B',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('academic_levels')->insert([
            ['id' => 1, 'tenant_id' => $tenantA, 'name' => 'Primary', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'tenant_id' => $tenantB, 'name' => 'Primary', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'tenant_id' => $tenantA, 'name' => 'Secondary', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'tenant_id' => $tenantB, 'name' => 'Secondary', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('grades')->insert([
            ['id' => 1, 'tenant_id' => $tenantA, 'academic_level_id' => 1, 'name' => 'Grade 1', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'tenant_id' => $tenantB, 'academic_level_id' => 2, 'name' => 'Grade 1', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'tenant_id' => $tenantB, 'academic_level_id' => 2, 'name' => 'Grade 2', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'tenant_id' => $tenantA, 'academic_level_id' => 3, 'name' => 'Grade 10', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'tenant_id' => $tenantB, 'academic_level_id' => 4, 'name' => 'Grade 10', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('teaching_groups')->insert([
            ['id' => 1, 'tenant_id' => $tenantA, 'grade_id' => 1, 'name' => 'Group 1', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'tenant_id' => $tenantB, 'grade_id' => 2, 'name' => 'Group 2', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'tenant_id' => $tenantB, 'grade_id' => 3, 'name' => 'Group 3', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'tenant_id' => $tenantA, 'grade_id' => 4, 'name' => 'Group 4', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'tenant_id' => $tenantB, 'grade_id' => 5, 'name' => 'Group 5', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'tenant_id' => $tenantA, 'grade_id' => null, 'name' => 'Group 6', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::connection('migration_test')->statement('PRAGMA foreign_keys = OFF');

        DB::table('teaching_groups')->insert([
            'id' => 7,
            'tenant_id' => $tenantB,
            'grade_id' => 999,
            'name' => 'Group 7',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::connection('migration_test')->statement('PRAGMA foreign_keys = ON');

        $log = Log::spy();

        $migration = require database_path('migrations/2026_12_28_132331_make_academic_structures_global.php');
        $migration->up();

        expect(DB::table('academic_levels')
            ->orderBy('id')
            ->get(['id', 'name_ar', 'name_en', 'sort_order'])
            ->map(fn ($level): array => [(int) $level->id, $level->name_ar, $level->name_en, (int) $level->sort_order])
            ->all())->toBe([
                [1, 'Primary', 'Primary', 1],
                [3, 'Secondary', 'Secondary', 2],
            ])
            ->and(DB::table('grades')
                ->orderBy('id')
                ->get(['id', 'academic_level_id', 'name_ar', 'name_en', 'sort_order'])
                ->map(fn ($grade): array => [
                    (int) $grade->id,
                    (int) $grade->academic_level_id,
                    $grade->name_ar,
                    $grade->name_en,
                    (int) $grade->sort_order,
                ])
                ->all())->toBe([
                    [1, 1, 'Grade 1', 'Grade 1', 1],
                    [3, 1, 'Grade 2', 'Grade 2', 2],
                    [4, 3, 'Grade 10', 'Grade 10', 1],
                ])
            ->and(DB::table('teaching_groups')
                ->orderBy('id')
                ->get(['id', 'grade_id'])
                ->mapWithKeys(fn ($group): array => [
                    (int) $group->id => $group->grade_id === null ? null : (int) $group->grade_id,
                ])
                ->all())->toBe([
                    1 => 1,
                    2 => 1,
                    3 => 3,
                    4 => 4,
                    5 => 4,
                    6 => null,
                    7 => null,
                ])
            ->and(Schema::hasColumns('academic_levels', ['name_ar', 'name_en', 'sort_order']))->toBeTrue()
            ->and(Schema::hasColumn('academic_levels', 'tenant_id'))->toBeFalse()
            ->and(Schema::hasColumn('academic_levels', 'name'))->toBeFalse()
            ->and(Schema::hasColumn('grades', 'tenant_id'))->toBeFalse()
            ->and(Schema::hasColumn('grades', 'name'))->toBeFalse()
            ->and(Schema::hasColumn('teaching_groups', 'tenant_id'))->toBeTrue();

        $log->shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $context['teaching_group_id'] === 7
                && $context['grade_id'] === 999);

        DB::connection('migration_test')->statement('PRAGMA foreign_keys = ON');

        expect(fn () => DB::table('grades')->where('id', 1)->delete())
            ->toThrow(QueryException::class)
            ->and(fn () => DB::table('academic_levels')->where('id', 1)->delete())
            ->toThrow(QueryException::class);
    } finally {
        DB::setDefaultConnection($originalConnection);
        DB::purge('migration_test');
    }
});
