<?php

namespace App\Models;

use App\Enums\MaterialType;
use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\TenantContext;
use Database\Factories\MaterialFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $tenant_id
 * @property string $title
 * @property string|null $description
 * @property MaterialType|null $type
 * @property string|null $file_path
 * @property string|null $external_url
 * @property bool $is_archived
 * @property int|null $uploaded_by
 */
#[Fillable([
    'title',
    'description',
    'type',
    'file_path',
    'external_url',
    'is_archived',
    'uploaded_by',
])]
class Material extends Model
{
    /** @use HasFactory<MaterialFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Material $material): void {
            if ($material->uploaded_by === null) {
                $material->uploaded_by = Auth::id();
            }
        });

        static::saving(function (Material $material): void {
            $type = $material->type;

            if (! $type instanceof MaterialType) {
                throw new AuthorizationException(__('app.messages.errors.material_type_required'));
            }

            if ($type === MaterialType::File && blank($material->file_path)) {
                throw new AuthorizationException(__('app.messages.errors.file_required_for_file_materials'));
            }

            if ($type === MaterialType::Link && blank($material->external_url)) {
                throw new AuthorizationException(__('app.messages.errors.url_required_for_link_materials'));
            }

            if (
                $type === MaterialType::Link
                && filter_var($material->external_url, FILTER_VALIDATE_URL) === false
            ) {
                throw new AuthorizationException(__('app.messages.errors.external_url_invalid'));
            }

            if ($type === MaterialType::File) {
                $material->external_url = null;
            } else {
                $material->file_path = null;
            }

            $tenant = app(TenantContext::class)->current();

            if (
                $tenant !== null
                && $material->uploaded_by !== null
                && ! DB::table('tenant_users')
                    ->where('tenant_id', $tenant->getKey())
                    ->where('user_id', $material->uploaded_by)
                    ->exists()
            ) {
                throw new AuthorizationException(__('app.messages.errors.uploader_tenant'));
            }
        });

        static::forceDeleted(function (Material $material): void {
            if ($material->file_path !== null) {
                Storage::disk('materials')->delete($material->file_path);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => MaterialType::class,
            'is_archived' => 'boolean',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function teachingGroups(): BelongsToMany
    {
        return $this->belongsToMany(TeachingGroup::class)
            ->withPivot('tenant_id')
            ->withTimestamps();
    }

    public function sessions(): BelongsToMany
    {
        return $this->belongsToMany(Session::class, 'material_session')
            ->withPivot('tenant_id')
            ->withTimestamps();
    }

    public function assignToTeachingGroup(TeachingGroup $group): void
    {
        $this->assertAssignmentIsInCurrentTenant($group);

        if (! $this->teachingGroups()->whereKey($group->getKey())->exists()) {
            $this->teachingGroups()->attach($group->getKey(), [
                'tenant_id' => $this->tenant_id,
            ]);
        }
    }

    public function assignToSession(Session $session): void
    {
        $this->assertAssignmentIsInCurrentTenant($session);

        if (! $this->sessions()->whereKey($session->getKey())->exists()) {
            $this->sessions()->attach($session->getKey(), [
                'tenant_id' => $this->tenant_id,
            ]);
        }
    }

    public function unassignFromTeachingGroup(TeachingGroup $group): void
    {
        $this->teachingGroups()->detach($group->getKey());
    }

    public function unassignFromSession(Session $session): void
    {
        $this->sessions()->detach($session->getKey());
    }

    private function assertAssignmentIsInCurrentTenant(Model $assignedModel): void
    {
        $tenant = app(TenantContext::class)->current();

        if (
            $tenant === null
            || (string) $this->tenant_id !== (string) $tenant->getKey()
            || (string) $assignedModel->getAttribute('tenant_id') !== (string) $tenant->getKey()
        ) {
            throw new AuthorizationException(__('app.messages.errors.assignments_tenant'));
        }
    }
}
