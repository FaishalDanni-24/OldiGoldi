<?php

namespace Tests\Unit;

use App\Models\Orders\Order;
use App\Models\Orders\OrderItem;
use App\Models\Orders\OrderStatusHistory;
use App\Models\Products\Product;
use App\Models\Users\Role;
use App\Models\Users\User;
use App\Services\OrderStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStatusServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_transition_updates_status_and_records_history(): void
    {
        $role = Role::factory()->create(['role_name' => 'customer']);
        $user = User::factory()->create(['role_id' => $role->role_id]);
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'pending_payment']);

        $service = app(OrderStatusService::class);
        $updated = $service->transition($order, 'paid', $user, 'paid via test');

        $this->assertEquals('paid', $updated->order_status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->order_id,
            'old_status' => 'pending_payment',
            'new_status' => 'paid',
        ]);
    }

    public function test_cancellation_before_shipping_restores_stock_once(): void
    {
        $role = Role::factory()->create(['role_name' => 'customer']);
        $user = User::factory()->create(['role_id' => $role->role_id]);
        $product = Product::factory()->create(['stock' => 0]);
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'paid']);
        OrderItem::factory()->create([
            'order_id' => $order->order_id,
            'product_id' => $product->product_id,
            'quantity' => 2,
        ]);

        $service = app(OrderStatusService::class);
        $service->transition($order, 'cancelled', $user, 'Cancel before shipping');
        $service->transition($order->fresh(), 'cancelled', $user, 'Repeated cancellation');

        $this->assertSame(2, $product->fresh()->stock);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->order_id)
            ->where('old_status', 'paid')
            ->where('new_status', 'cancelled')
            ->count());
        $this->assertSame(0, OrderStatusHistory::where('order_id', $order->order_id)
            ->where('old_status', 'cancelled')
            ->where('new_status', 'cancelled')
            ->count());
    }

    public function test_cancellation_after_shipping_does_not_restore_stock(): void
    {
        $role = Role::factory()->create(['role_name' => 'customer']);
        $user = User::factory()->create(['role_id' => $role->role_id]);
        $product = Product::factory()->create(['stock' => 0]);
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'shipped']);
        OrderItem::factory()->create([
            'order_id' => $order->order_id,
            'product_id' => $product->product_id,
            'quantity' => 1,
        ]);

        app(OrderStatusService::class)->transition($order, 'cancelled', $user);

        $this->assertSame(0, $product->fresh()->stock);
    }
}
