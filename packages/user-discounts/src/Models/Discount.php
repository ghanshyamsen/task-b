<?php

namespace Taskb\UserDiscounts\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Discount extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'value' => 'decimal:4',
        'active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'max_uses_per_user' => 'integer',
        'max_global_uses' => 'integer',
        'stacking_priority' => 'integer',
        'global_usage_count' => 'integer',
    ];

    public function userDiscounts(): HasMany
    {
        return $this->hasMany(UserDiscount::class);
    }

    public function isActive(CarbonImmutable $at = null): bool
    {
        $at = $at ?? CarbonImmutable::now();

        if (! $this->active) {
            return false;
        }

        if ($this->starts_at && $at->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $at->gte($this->ends_at)) {
            return false;
        }

        if ($this->max_global_uses && $this->global_usage_count >= $this->max_global_uses) {
            return false;
        }

        return true;
    }
}
