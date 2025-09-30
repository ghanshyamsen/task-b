<?php

namespace Taskb\UserDiscounts\Services;

class DiscountApplicationResult
{
    public function __construct(
        public float $originalAmount,
        public float $discountAmount,
        public float $finalAmount,
        public array $breakdown,
        public array $appliedDiscounts
    ) {
    }

    public function toArray(): array
    {
        return [
            'original_amount' => $this->originalAmount,
            'discount_amount' => $this->discountAmount,
            'final_amount' => $this->finalAmount,
            'breakdown' => $this->breakdown,
            'applied_discounts' => $this->appliedDiscounts,
        ];
    }
}
