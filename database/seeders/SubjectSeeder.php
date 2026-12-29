<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subjects = [
            ['name_ar' => 'اللغة العربية', 'name_en' => 'Arabic'],
            ['name_ar' => 'اللغة الإنجليزية', 'name_en' => 'English'],
            ['name_ar' => 'اللغة الفرنسية', 'name_en' => 'French'],
            ['name_ar' => 'اللغة الألمانية', 'name_en' => 'German'],
            ['name_ar' => 'الرياضيات', 'name_en' => 'Mathematics'],
            ['name_ar' => 'العلوم', 'name_en' => 'Science'],
            ['name_ar' => 'الدراسات الاجتماعية', 'name_en' => 'Social Studies'],
            ['name_ar' => 'الفيزياء', 'name_en' => 'Physics'],
            ['name_ar' => 'الكيمياء', 'name_en' => 'Chemistry'],
            ['name_ar' => 'الأحياء', 'name_en' => 'Biology'],
            ['name_ar' => 'التاريخ', 'name_en' => 'History'],
            ['name_ar' => 'الجغرافيا', 'name_en' => 'Geography'],
            ['name_ar' => 'الفلسفة والمنطق', 'name_en' => 'Philosophy and Logic'],
            ['name_ar' => 'علم النفس والاجتماع', 'name_en' => 'Psychology and Sociology'],
            ['name_ar' => 'الحاسب الآلي', 'name_en' => 'Computer Science'],
        ];

        $existingSubjects = Subject::query()->orderBy('id')->get();

        foreach ($subjects as $subjectData) {
            $names = [
                $this->normalizeName($subjectData['name_ar']),
                $this->normalizeName($subjectData['name_en']),
            ];

            $existing = $existingSubjects->first(
                fn (Subject $subject): bool => in_array($this->normalizeName($subject->name_ar), $names, true)
                    || in_array($this->normalizeName($subject->name_en), $names, true),
            );

            if ($existing !== null) {
                $existing->update($subjectData);

                continue;
            }

            $existingSubjects->push(Subject::query()->create($subjectData));
        }
    }

    private function normalizeName(?string $name): string
    {
        return mb_strtolower(preg_replace('/^\s+|\s+$/u', '', (string) $name) ?? trim((string) $name));
    }
}
