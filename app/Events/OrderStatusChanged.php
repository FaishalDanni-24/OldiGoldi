<?php

namespace App\Events;

use App\Models\Orders\Order;
use App\Models\Users\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $oldStatus,
        public string $newStatus,
        public ?User $actor = null,
        public ?string $note = null,
    ) {}
}
