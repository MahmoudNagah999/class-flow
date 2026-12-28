<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_levels', function (Blueprint $table): void {
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::table('grades', function (Blueprint $table): void {
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::table('teaching_groups', function (Blueprint $table): void {
            $table->dropForeign(['grade_id']);
        });

        Schema::table('grades', function (Blueprint $table): void {
            $table->dropForeign(['tenant_id', 'academic_level_id']);
            $table->dropForeign(['tenant_id']);
            $table->dropUnique('grades_tenant_id_academic_level_id_name_unique');
        });

        Schema::table('academic_levels', function (Blueprint $table): void {
            $table->dropForeign(['tenant_id']);
            $table->dropUnique('academic_levels_tenant_id_name_unique');
            $table->dropUnique('academic_levels_tenant_id_id_unique');
        });

        DB::transaction(function (): void {
            $levelIdsByLegacyName = [];
            $duplicateLevelIds = [];

            foreach (DB::table('academic_levels')->orderBy('id')->get() as $level) {
                $legacyName = (string) $level->name;

                if (! array_key_exists($legacyName, $levelIdsByLegacyName)) {
                    $levelIdsByLegacyName[$legacyName] = (int) $level->id;

                    DB::table('academic_levels')
                        ->where('id', $level->id)
                        ->update([
                            'name_ar' => $legacyName,
                            'name_en' => $legacyName,
                            'sort_order' => count($levelIdsByLegacyName),
                        ]);

                    continue;
                }

                $duplicateLevelIds[] = (int) $level->id;
            }

            $gradeIdsByStructure = [];
            $gradeIdMap = [];
            $survivingGrades = [];
            $duplicateGradeIds = [];
            $gradeSortOrders = [];

            foreach (DB::table('grades')->orderBy('id')->get() as $grade) {
                $levelId = $levelIdsByLegacyName[
                    (string) DB::table('academic_levels')
                        ->where('id', $grade->academic_level_id)
                        ->value('name')
                ] ?? null;

                if ($levelId === null) {
                    $duplicateGradeIds[] = (int) $grade->id;

                    continue;
                }

                $gradeName = (string) $grade->name;
                $structureKey = serialize([$levelId, $gradeName]);

                if (! array_key_exists($structureKey, $gradeIdsByStructure)) {
                    $gradeIdsByStructure[$structureKey] = (int) $grade->id;
                    $gradeIdMap[(int) $grade->id] = (int) $grade->id;
                    $gradeSortOrders[$levelId] = ($gradeSortOrders[$levelId] ?? 0) + 1;
                    $survivingGrades[] = [
                        'id' => (int) $grade->id,
                        'academic_level_id' => $levelId,
                        'name' => $gradeName,
                        'sort_order' => $gradeSortOrders[$levelId],
                    ];

                    continue;
                }

                $survivorId = $gradeIdsByStructure[$structureKey];
                $gradeIdMap[(int) $grade->id] = $survivorId;
                $duplicateGradeIds[] = (int) $grade->id;
            }

            foreach (DB::table('teaching_groups')->orderBy('id')->get(['id', 'grade_id']) as $group) {
                if ($group->grade_id === null) {
                    continue;
                }

                $gradeId = (int) $group->grade_id;

                if (array_key_exists($gradeId, $gradeIdMap)) {
                    DB::table('teaching_groups')
                        ->where('id', $group->id)
                        ->update(['grade_id' => $gradeIdMap[$gradeId]]);

                    continue;
                }

                DB::table('teaching_groups')
                    ->where('id', $group->id)
                    ->update(['grade_id' => null]);

                Log::warning('Teaching group grade could not be matched while globalizing academic structures.', [
                    'teaching_group_id' => (int) $group->id,
                    'grade_id' => $gradeId,
                ]);
            }

            if ($duplicateGradeIds !== []) {
                DB::table('grades')->whereIn('id', $duplicateGradeIds)->delete();
            }

            foreach ($survivingGrades as $grade) {
                DB::table('grades')
                    ->where('id', $grade['id'])
                    ->update([
                        'academic_level_id' => $grade['academic_level_id'],
                        'name_ar' => $grade['name'],
                        'name_en' => $grade['name'],
                        'sort_order' => $grade['sort_order'],
                    ]);
            }

            if ($duplicateLevelIds !== []) {
                DB::table('academic_levels')->whereIn('id', $duplicateLevelIds)->delete();
            }
        });

        Schema::table('academic_levels', function (Blueprint $table): void {
            $table->dropColumn(['tenant_id', 'name']);
        });

        Schema::table('grades', function (Blueprint $table): void {
            $table->dropColumn(['tenant_id', 'name']);
        });

        Schema::table('academic_levels', function (Blueprint $table): void {
            $table->unique(['name_ar', 'name_en']);
        });

        Schema::table('grades', function (Blueprint $table): void {
            $table->foreign('academic_level_id')
                ->references('id')
                ->on('academic_levels')
                ->restrictOnDelete();
            $table->unique(['academic_level_id', 'name_ar', 'name_en']);
        });

        Schema::table('teaching_groups', function (Blueprint $table): void {
            $table->foreign('grade_id')
                ->references('id')
                ->on('grades')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new LogicException('Global academic structure migration cannot be reversed after tenant rows are merged.');
    }
};
