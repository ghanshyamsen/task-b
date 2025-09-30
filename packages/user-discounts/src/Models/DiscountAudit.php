<?php

namespace Taskb\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DiscountAudit extends Model
{
    protected $guarded = [];

    protected $casts = [
        'original_amount' => 'decimal:4',
        'discount_amount' => 'decimal:4',
        'final_amount' => 'decimal:4',
        'breakdown' => 'array',
        'context' => 'array',
    ];

    public function user(): MorphTo
    {
        return $this->morphTo();
    }
}
