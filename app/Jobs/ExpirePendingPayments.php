<?php

namespace App\Jobs;

use App\Models\Orders\Order;
use App\Models\Payments\Payment;
use App\Services\OrderStatusService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ExpirePendingPayments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(protected OrderStatusService $orderStatusService) {}

    public function handle(): void
    {
        $expiredPayments = Payment::query()
            ->where('payment_status', Payment::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expiredPayments as $expiredPayment) {
            DB::transaction(function () use ($expiredPayment): void {
                $payment = Payment::query()
                    ->whereKey($expiredPayment->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $payment || $payment->payment_status !== Payment::STATUS_PENDING || $payment->expires_at === null || ! $payment->expires_at->isPast()) {
                    return;
                }

                $payment->payment_status = Payment::STATUS_EXPIRED;
                $payment->save();

                $order = Order::query()->whereKey($payment->order_id)->first();
                if ($order && $order->order_status === Order::STATUS_PENDING_PAYMENT) {
                    $this->orderStatusService->transition($order, Order::STATUS_CANCELLED, null, 'Payment expired.');
                }
            });
        }
    }
}
