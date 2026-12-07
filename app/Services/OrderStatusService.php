<?php

namespace App\Services;

use App\Events\OrderStatusChanged;
use App\Models\Orders\Order;
use App\Models\Users\User;

class OrderStatusService
{
    public function transition(Order $order, string $newStatus, ?User $actor = null, ?string $note = null): Order
    {
        $old = $order->order_status;
        $order->order_status = $newStatus;
        $order->save();

        event(new OrderStatusChanged($order->fresh(), $old, $newStatus, $actor, $note));

        return $order->fresh();
    }
}
