<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table): void {
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
        });

        Schema::table('teaching_groups', function (Blueprint $table): void {
            $table->dropForeign(['subject_id']);
        });

        Schema::table('subjects', function (Blueprint $table): void {
            $table->dropForeign(['tenant_id']);
            $table->dropUnique('subjects_tenant_id_name_unique');
        });

        DB::transaction(function (): void {
            $subjectIdsByNormalizedName = [];
            $subjectIdMap = [];
            $survivingSubjects = [];
            $duplicateSubjectIds = [];

            foreach (DB::table('subjects')->orderBy('id')->get() as $subject) {
                $subjectId = (int) $subject->id;
                $trimmedName = $this->trimName((string) $subject->name);
                $normalizedName = mb_strtolower($trimmedName);

                if (! array_key_exists($normalizedName, $subjectIdsByNormalizedName)) {
                    $subjectIdsByNormalizedName[$normalizedName] = $subjectId;
                    $subjectIdMap[$subjectId] = $subjectId;
                    $survivingSubjects[] = [
                        'id' => $subjectId,
                        'name' => $trimmedName,
                    ];

                    continue;
                }

                $subjectIdMap[$subjectId] = $subjectIdsByNormalizedName[$normalizedName];
                $duplicateSubjectIds[] = $subjectId;
            }

            foreach (DB::table('teaching_groups')->orderBy('id')->get(['id', 'subject_id']) as $group) {
                if ($group->subject_id === null) {
                    continue;
                }

                $subjectId = (int) $group->subject_id;
                $survivorId = $subjectIdMap[$subjectId] ?? null;

                if ($survivorId === null || $survivorId === $subjectId) {
                    continue;
                }

                DB::table('teaching_groups')
                    ->where('id', $group->id)
                    ->update(['subject_id' => $survivorId]);
            }

            if ($duplicateSubjectIds !== []) {
                DB::table('subjects')->whereIn('id', $duplicateSubjectIds)->delete();
            }

            foreach ($survivingSubjects as $subject) {
                DB::table('subjects')
                    ->where('id', $subject['id'])
                    ->update([
                        'name_ar' => $subject['name'],
                        'name_en' => $subject['name'],
                    ]);
            }
        });

        Schema::table('subjects', function (Blueprint $table): void {
            $table->dropColumn(['tenant_id', 'name']);
        });

        Schema::table('subjects', function (Blueprint $table): void {
            $table->unique(['name_ar', 'name_en']);
        });

        Schema::table('teaching_groups', function (Blueprint $table): void {
            $table->foreign('subject_id')
                ->references('id')
                ->on('subjects')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new LogicException('Global subjects migration cannot be reversed after tenant rows are merged.');
    }

    private function trimName(string $name): string
    {
        return preg_replace('/^\s+|\s+$/u', '', $name) ?? trim($name);
    }
};
