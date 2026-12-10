<?php

namespace App\Services;

use App\Events\OrderStatusChanged;
use App\Models\Orders\Order;
use App\Models\Orders\OrderItem;
use App\Models\Users\User;
use Illuminate\Support\Facades\DB;

class OrderStatusService
{
    /**
     * @var array<int, string>
     */
    private const CANCELLATION_STOCK_RESTORE_STATUSES = [
        Order::STATUS_PENDING_PAYMENT,
        Order::STATUS_PAID,
        Order::STATUS_PROCESSING,
    ];

    public function transition(Order $order, string $newStatus, ?User $actor = null, ?string $note = null): Order
    {
        $orderId = (int) $order->getKey();

        $result = DB::transaction(function () use ($orderId, $newStatus): array {
            $lockedOrder = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            $oldStatus = (string) $lockedOrder->order_status;

            if (
                ($oldStatus === Order::STATUS_CANCELLED && $newStatus === Order::STATUS_CANCELLED)
                || ($oldStatus === Order::STATUS_CANCELLED && $newStatus === Order::STATUS_PAID)
            ) {
                return ['old' => $oldStatus, 'noop' => true];
            }

            $lockedOrder->order_status = $newStatus;
            $lockedOrder->save();

            if ($newStatus === Order::STATUS_CANCELLED && in_array($oldStatus, self::CANCELLATION_STOCK_RESTORE_STATUSES, true)) {
                $this->restoreStock($lockedOrder);
            }

            return ['old' => $oldStatus, 'noop' => false];
        });

        $order->refresh();

        if ($result['noop']) {
            return $order;
        }

        event(new OrderStatusChanged($order->fresh(), $result['old'], $newStatus, $actor, $note));

        return $order->fresh();
    }

    private function restoreStock(Order $order): void
    {
        $items = OrderItem::query()->where('order_id', $order->order_id)->get();

        foreach ($items as $item) {
            if ($item->product_id === null || (int) $item->quantity < 1) {
                continue;
            }

            DB::table('products')
                ->where('product_id', $item->product_id)
                ->increment('stock', (int) $item->quantity);
        }
    }
}
