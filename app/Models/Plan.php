<?php

namespace App\Models;

use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 * @property string|null $name_en
 * @property string|null $description
 * @property string|null $description_en
 * @property-read string $display_name
 * @property-read string|null $display_description
 * @property string $price
 * @property int $duration_days
 * @property bool $is_active
 */
#[Fillable(['name', 'name_en', 'description', 'description_en', 'price', 'duration_days', 'is_active'])]
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * `name` and `description` hold the Arabic text. The English columns are
     * used in the English interface when they are filled.
     *
     * @return Attribute<string, never>
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized($this->name_en, $this->name));
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function displayDescription(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->localized($this->description_en, $this->description));
    }

    private function localized(?string $english, ?string $arabic): ?string
    {
        return app()->getLocale() === 'en' && filled($english) ? $english : $arabic;
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return HasMany<SubscriptionPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }
}
