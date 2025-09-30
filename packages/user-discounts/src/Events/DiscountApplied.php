<?php

namespace Taskb\UserDiscounts\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Taskb\UserDiscounts\Models\DiscountAudit;
use Taskb\UserDiscounts\Services\DiscountApplicationResult;

class DiscountApplied
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public DiscountApplicationResult $result,
        public DiscountAudit $audit
    ) {
    }
}
