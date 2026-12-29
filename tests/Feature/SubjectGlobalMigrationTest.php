<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('merges duplicate tenant subjects into global bilingual subjects and keeps every teaching group', function (): void {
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

        DB::table('subjects')->insert([
            ['id' => 1, 'tenant_id' => $tenantA, 'name' => ' Mathematics ', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'tenant_id' => $tenantB, 'name' => 'mathematics', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'tenant_id' => $tenantA, 'name' => 'اللغة العربية', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'tenant_id' => $tenantB, 'name' => ' اللغة العربية ', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('teaching_groups')->insert([
            ['id' => 1, 'tenant_id' => $tenantA, 'subject_id' => 1, 'name' => 'Group 1', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'tenant_id' => $tenantB, 'subject_id' => 2, 'name' => 'Group 2', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'tenant_id' => $tenantB, 'subject_id' => 3, 'name' => 'Group 3', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'tenant_id' => $tenantA, 'subject_id' => 4, 'name' => 'Group 4', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'tenant_id' => $tenantA, 'subject_id' => null, 'name' => 'Group 5', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $migration = require database_path('migrations/2026_12_29_082625_make_subjects_global.php');
        $migration->up();

        expect(DB::table('subjects')
            ->orderBy('id')
            ->get(['id', 'name_ar', 'name_en'])
            ->map(fn ($subject): array => [
                (int) $subject->id,
                $subject->name_ar,
                $subject->name_en,
            ])
            ->all())->toBe([
                [1, 'Mathematics', 'Mathematics'],
                [3, 'اللغة العربية', 'اللغة العربية'],
            ])
            ->and(DB::table('teaching_groups')->count())->toBe(5)
            ->and(DB::table('teaching_groups')
                ->orderBy('id')
                ->get(['id', 'subject_id'])
                ->mapWithKeys(fn ($group): array => [
                    (int) $group->id => $group->subject_id === null ? null : (int) $group->subject_id,
                ])
                ->all())->toBe([
                    1 => 1,
                    2 => 1,
                    3 => 3,
                    4 => 3,
                    5 => null,
                ])
            ->and(Schema::hasColumns('subjects', ['name_ar', 'name_en']))->toBeTrue()
            ->and(Schema::hasColumn('subjects', 'tenant_id'))->toBeFalse()
            ->and(Schema::hasColumn('subjects', 'name'))->toBeFalse();

        DB::connection('migration_test')->statement('PRAGMA foreign_keys = ON');

        expect(fn () => DB::table('subjects')->insert([
            'name_ar' => 'Mathematics',
            'name_en' => 'Mathematics',
            'created_at' => $now,
            'updated_at' => $now,
        ]))->toThrow(QueryException::class)
            ->and(fn () => DB::table('subjects')->where('id', 1)->delete())
            ->toThrow(QueryException::class)
            ->and(fn () => DB::table('subjects')->where('id', 3)->delete())
            ->toThrow(QueryException::class);
    } finally {
        DB::setDefaultConnection($originalConnection);
        DB::purge('migration_test');
    }
});
