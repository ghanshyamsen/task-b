<?php

namespace Taskb\UserDiscounts\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class UserDiscount extends Model
{
    protected $guarded = [];

    protected $casts = [
        'usage_limit' => 'integer',
        'usage_count' => 'integer',
        'assigned_at' => 'datetime',
        'revoked_at' => 'datetime',
        'expires_at' => 'datetime',
        'meta' => 'array',
    ];

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    public function audits(): HasMany
    {
        return $this->hasMany(DiscountAudit::class);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(CarbonImmutable $at = null): bool
    {
        $at = $at ?? CarbonImmutable::now();

        if ($this->expires_at && $at->gte($this->expires_at)) {
            return true;
        }

        $discount = $this->discount;

        return $discount && ! $discount->isActive($at);
    }

    public function hasUsageRemaining(): bool
    {
        if ($this->usage_limit === null) {
            return true;
        }

        return $this->usage_count < $this->usage_limit;
    }
}
