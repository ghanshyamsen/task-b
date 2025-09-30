<?php

return [
    /**
     * Configure stacking precedence. Lower numbers run first.
     */
    'stacking_order' => [
        'percentage' => 1,
        'fixed' => 2,
    ],

    /**
     * Maximum cumulative percentage discount that can be applied in a single operation.
     */
    'max_percentage_cap' => 50,

    /**
     * Rounding configuration applied to intermediate and final discount amounts.
     */
    'rounding' => [
        'precision' => 2,
        'mode' => PHP_ROUND_HALF_UP,
    ],

    /**
     * Default per-user usage limit when assigning discounts if not explicitly provided.
     */
    'default_usage_limit' => null,
];
