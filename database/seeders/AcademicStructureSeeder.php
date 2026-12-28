<?php

namespace Database\Seeders;

use App\Models\AcademicLevel;
use App\Models\Grade;
use Illuminate\Database\Seeder;

class AcademicStructureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $academicStructure = [
            [
                'name_ar' => 'ابتدائي',
                'name_en' => 'Primary',
                'sort_order' => 1,
                'grades' => [
                    ['name_ar' => 'أولى ابتدائي', 'name_en' => 'Primary 1'],
                    ['name_ar' => 'تانية ابتدائي', 'name_en' => 'Primary 2'],
                    ['name_ar' => 'تالتة ابتدائي', 'name_en' => 'Primary 3'],
                    ['name_ar' => 'رابعة ابتدائي', 'name_en' => 'Primary 4'],
                    ['name_ar' => 'خامسة ابتدائي', 'name_en' => 'Primary 5'],
                    ['name_ar' => 'سادسة ابتدائي', 'name_en' => 'Primary 6'],
                ],
            ],
            [
                'name_ar' => 'إعدادي',
                'name_en' => 'Preparatory',
                'sort_order' => 2,
                'grades' => [
                    ['name_ar' => 'أولى إعدادي', 'name_en' => 'Preparatory 1'],
                    ['name_ar' => 'تانية إعدادي', 'name_en' => 'Preparatory 2'],
                    ['name_ar' => 'تالتة إعدادي', 'name_en' => 'Preparatory 3'],
                ],
            ],
            [
                'name_ar' => 'ثانوي',
                'name_en' => 'Secondary',
                'sort_order' => 3,
                'grades' => [
                    ['name_ar' => 'أولى ثانوي', 'name_en' => 'Secondary 1'],
                    ['name_ar' => 'تانية ثانوي', 'name_en' => 'Secondary 2'],
                    ['name_ar' => 'تالتة ثانوي', 'name_en' => 'Secondary 3'],
                ],
            ],
        ];

        foreach ($academicStructure as $academicLevelData) {
            $grades = $academicLevelData['grades'];
            unset($academicLevelData['grades']);

            $academicLevel = AcademicLevel::query()->updateOrCreate(
                [
                    'name_ar' => $academicLevelData['name_ar'],
                    'name_en' => $academicLevelData['name_en'],
                ],
                ['sort_order' => $academicLevelData['sort_order']],
            );

            foreach ($grades as $index => $gradeData) {
                Grade::query()->updateOrCreate(
                    [
                        'academic_level_id' => $academicLevel->getKey(),
                        'name_ar' => $gradeData['name_ar'],
                        'name_en' => $gradeData['name_en'],
                    ],
                    ['sort_order' => $index + 1],
                );
            }
        }
    }
}
