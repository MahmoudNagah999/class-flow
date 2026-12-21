<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\TenantContext;
use Database\Factories\GradeFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'academic_level_id'])]
class Grade extends Model
{
    /** @use HasFactory<GradeFactory> */
    use BelongsToTenant, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Grade $grade): void {
            $tenant = app(TenantContext::class)->current();
            $level = AcademicLevel::query()->find($grade->academic_level_id);

            if (
                $tenant === null
                || $level === null
                || (string) $level->tenant_id !== (string) $tenant->getKey()
                || ($grade->exists && (string) $grade->tenant_id !== (string) $tenant->getKey())
            ) {
                throw new AuthorizationException('The grade must belong to an academic level in the current tenant.');
            }
        });
    }

    /**
     * @return BelongsTo<AcademicLevel, $this>
     */
    public function academicLevel(): BelongsTo
    {
        return $this->belongsTo(AcademicLevel::class);
    }
}
