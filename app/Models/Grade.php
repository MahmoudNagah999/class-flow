<?php

namespace App\Models;

use Database\Factories\GradeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name_ar', 'name_en', 'academic_level_id', 'sort_order'])]
class Grade extends Model
{
    /** @use HasFactory<GradeFactory> */
    use HasFactory;

    /**
     * Order grades by their academic level school order, then by grade order.
     *
     * Grade sort orders restart at 1 inside every academic level, so ordering
     * by grades.sort_order alone mixes the levels together.
     *
     * @param  Builder<Grade>  $query
     * @return Builder<Grade>
     */
    public function scopeInSchoolOrder(Builder $query, string $direction = 'asc'): Builder
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        $academicLevelSortOrder = AcademicLevel::query()
            ->select('academic_levels.sort_order')
            ->whereColumn('academic_levels.id', 'grades.academic_level_id')
            ->limit(1);

        return $query
            ->orderBy($academicLevelSortOrder, $direction)
            ->orderBy('grades.sort_order', $direction)
            ->orderBy('grades.id', $direction);
    }

    /**
     * @return BelongsTo<AcademicLevel, $this>
     */
    public function academicLevel(): BelongsTo
    {
        return $this->belongsTo(AcademicLevel::class);
    }
}
