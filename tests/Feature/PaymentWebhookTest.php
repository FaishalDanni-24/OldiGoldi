<?php

namespace Tests\Feature;

use App\Jobs\ExpirePendingPayments;
use App\Models\Orders\Order;
use App\Models\Orders\OrderItem;
use App\Models\Orders\OrderStatusHistory;
use App\Models\Payments\Payment;
use App\Models\Products\Product;
use App\Models\Users\Address;
use App\Models\Users\Role;
use App\Models\Users\User;
use App\Services\OrderStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        $role = Role::factory()->create(['role_name' => 'customer']);

        return User::factory()->create(['role_id' => $role->role_id, 'account_status' => 'active']);
    }

    private function makeOrderWithPayment(User $user): array
    {
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 100000]);
        $address = Address::factory()->create(['user_id' => $user->user_id]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/cart/items', [
            'product_id' => $product->product_id,
            'quantity' => 1,
        ]);
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $address->address_id,
        ]);

        $order = Order::where('customer_id', $user->user_id)->first();
        $payment = Payment::where('order_id', $order->order_id)->first();

        return [$order, $payment];
    }

    public function test_webhook_rejects_missing_invoice_number(): void
    {
        $this->postJson('/api/v1/payments/webhook/sandbox', ['transaction' => ['status' => 'SUCCESS']])
            ->assertStatus(422);
    }

    public function test_webhook_marks_payment_paid(): void
    {
        $user = $this->customer();
        [$order, $payment] = $this->makeOrderWithPayment($user);

        $response = $this->postJson('/api/v1/payments/webhook/sandbox', [
            'order' => ['invoice_number' => $order->order_number, 'amount' => 100000],
            'transaction' => ['status' => 'SUCCESS', 'original_request_id' => 'EVT-001'],
        ]);

        $response->assertStatus(201);
        $this->assertEquals('paid', $payment->fresh()->payment_status);
        $this->assertEquals('paid', $order->fresh()->order_status);
    }

    public function test_late_success_webhook_does_not_reopen_cancelled_order_or_restore_stock_twice(): void
    {
        $user = $this->customer();
        [$order, $payment] = $this->makeOrderWithPayment($user);
        $product = Product::findOrFail(OrderItem::query()->where('order_id', $order->order_id)->value('product_id'));

        $payment->payment_method = null;
        $payment->provider_transaction_id = null;
        $payment->paid_at = null;
        $payment->save();

        app(OrderStatusService::class)->transition($order->fresh(), 'cancelled', $user, 'Cancel before payment webhook');
        $stockAfterCancellation = $product->fresh()->stock;

        $this->postJson('/api/v1/payments/webhook/sandbox', [
            'order' => ['invoice_number' => $order->order_number],
            'transaction' => ['status' => 'SUCCESS', 'original_request_id' => 'EVT-CANCELLED-SUCCESS'],
            'channel' => ['id' => 'EMONEY_DANA'],
            'service' => ['id' => 'EMONEY'],
            'acquirer' => ['id' => 'DANA'],
        ])->assertStatus(201);

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame('pending', $payment->fresh()->payment_status);
        $this->assertNull($payment->fresh()->payment_method);
        $this->assertNull($payment->fresh()->paid_at);
        $this->assertNull($payment->fresh()->provider_transaction_id);
        $this->assertSame($stockAfterCancellation, $product->fresh()->stock);
        $this->assertSame(0, OrderStatusHistory::where('order_id', $order->order_id)
            ->where('old_status', 'cancelled')
            ->where('new_status', 'paid')
            ->count());
        $this->assertSame(0, DB::table('notifications')->where('type', 'App\Notifications\PaymentSucceededNotification')->count());
    }

    public function test_expired_webhook_cancels_pending_payment_order_restores_stock_once(): void
    {
        $user = $this->customer();
        [$order, $payment] = $this->makeOrderWithPayment($user);
        $product = Product::findOrFail(OrderItem::query()->where('order_id', $order->order_id)->value('product_id'));
        $stockBeforeExpiry = $product->fresh()->stock;

        $payment->payment_status = Payment::STATUS_PENDING;
        $payment->save();

        $this->postJson('/api/v1/payments/webhook/sandbox', [
            'order' => ['invoice_number' => $order->order_number],
            'transaction' => ['status' => 'EXPIRED', 'original_request_id' => 'EVT-EXPIRED-1'],
        ])->assertStatus(201);

        $this->assertSame('expired', $payment->fresh()->payment_status);
        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame($stockBeforeExpiry + 1, $product->fresh()->stock);

        $this->postJson('/api/v1/payments/webhook/sandbox', [
            'order' => ['invoice_number' => $order->order_number],
            'transaction' => ['status' => 'EXPIRED', 'original_request_id' => 'EVT-EXPIRED-2'],
        ])->assertStatus(201);

        app(ExpirePendingPayments::class)->handle();

        $this->assertSame($stockBeforeExpiry + 1, $product->fresh()->stock);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->order_id)
            ->where('old_status', 'pending_payment')
            ->where('new_status', 'cancelled')
            ->count());
    }

    public function test_scheduled_payment_expiry_cancels_pending_order_restores_stock_once(): void
    {
        $user = $this->customer();
        [$order, $payment] = $this->makeOrderWithPayment($user);
        $product = Product::findOrFail(OrderItem::query()->where('order_id', $order->order_id)->value('product_id'));
        $stockBeforeExpiry = $product->fresh()->stock;

        $payment->payment_status = Payment::STATUS_PENDING;
        $payment->expires_at = now()->subMinute();
        $payment->save();

        app(ExpirePendingPayments::class)->handle();
        app(ExpirePendingPayments::class)->handle();

        $this->assertSame('expired', $payment->fresh()->payment_status);
        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame($stockBeforeExpiry + 1, $product->fresh()->stock);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->order_id)
            ->where('old_status', 'pending_payment')
            ->where('new_status', 'cancelled')
            ->count());
    }

    public function test_webhook_records_dana_method_paid_history_and_ignores_duplicate(): void
    {
        $user = $this->customer();
        [$order, $payment] = $this->makeOrderWithPayment($user);
        $originalStatus = $order->order_status;

        $event = [
            'order' => ['invoice_number' => $order->order_number, 'amount' => 100000],
            'transaction' => ['status' => 'SUCCESS', 'original_request_id' => 'EVT-DANA-001'],
            'channel' => ['id' => 'EMONEY_DANA'],
            'service' => ['id' => 'EMONEY'],
            'acquirer' => ['id' => 'DANA'],
        ];

        $this->postJson('/api/v1/payments/webhook/sandbox', $event)->assertStatus(201);

        $this->assertSame('DANA', $payment->fresh()->payment_method);
        $this->assertSame('paid', $order->fresh()->order_status);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->order_id)
            ->where('old_status', $originalStatus)
            ->where('new_status', 'paid')
            ->count());

        $this->postJson('/api/v1/payments/webhook/sandbox', $event)
            ->assertStatus(200)
            ->assertJsonPath('duplicate', true);

        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->order_id)
            ->where('old_status', $originalStatus)
            ->where('new_status', 'paid')
            ->count());
    }

    public function test_webhook_is_idempotent(): void
    {
        $user = $this->customer();
        [$order, $payment] = $this->makeOrderWithPayment($user);

        $this->postJson('/api/v1/payments/webhook/sandbox', [
            'order' => ['invoice_number' => $order->order_number, 'amount' => 100000],
            'transaction' => ['status' => 'SUCCESS', 'original_request_id' => 'EVT-DUP'],
        ])->assertStatus(201);

        $second = $this->postJson('/api/v1/payments/webhook/sandbox', [
            'order' => ['invoice_number' => $order->order_number, 'amount' => 100000],
            'transaction' => ['status' => 'SUCCESS', 'original_request_id' => 'EVT-DUP'],
        ]);

        $second->assertStatus(200)
            ->assertJsonPath('duplicate', true);
    }

    public function test_webhook_marks_payment_failed(): void
    {
        $user = $this->customer();
        [$order, $payment] = $this->makeOrderWithPayment($user);

        $this->postJson('/api/v1/payments/webhook/sandbox', [
            'order' => ['invoice_number' => $order->order_number, 'amount' => 100000],
            'transaction' => ['status' => 'FAILED', 'original_request_id' => 'EVT-FAIL'],
        ])->assertStatus(201);

        $this->assertEquals('failed', $payment->fresh()->payment_status);
    }

    public function test_webhook_handles_verification_probe(): void
    {
        $this->post('/api/v1/payments/webhook/sandbox', [], ['Content-Type' => 'application/json'])
            ->assertStatus(200);
    }
}
