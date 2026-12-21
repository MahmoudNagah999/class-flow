<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\AcademicLevelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class AcademicLevel extends Model
{
    /** @use HasFactory<AcademicLevelFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return HasMany<Grade, $this>
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }
}
