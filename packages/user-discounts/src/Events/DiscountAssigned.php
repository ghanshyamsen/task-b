<?php

namespace Taskb\UserDiscounts\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Taskb\UserDiscounts\Models\UserDiscount;

class DiscountAssigned
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(public UserDiscount $userDiscount)
    {
    }
}
