<?php

namespace Tests\Feature;

use App\Models\Orders\Order;
use App\Models\Orders\OrderItem;
use App\Models\Payments\Payment;
use App\Models\Products\Product;
use App\Models\Shipments\Shipment;
use App\Models\Users\User;
use Database\Seeders\RoleSeeder;
use Tests\TestCase;

class AdminOrdersTest extends TestCase
{
    private function seedRoles(): void
    {
        $this->seed(RoleSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->create(['role_id' => 1, 'account_status' => User::STATUS_ACTIVE]);
    }

    private function customer(): User
    {
        return User::factory()->create(['role_id' => 2, 'account_status' => User::STATUS_ACTIVE]);
    }

    public function test_admin_can_list_all_orders_from_every_user(): void
    {
        $this->seedRoles();
        $admin = $this->admin();

        $customerA = $this->customer();
        $customerB = $this->customer();

        Order::factory()->create(['customer_id' => $customerA->user_id]);
        Order::factory()->create(['customer_id' => $customerA->user_id]);
        Order::factory()->create(['customer_id' => $customerB->user_id]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/orders');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(3, $data);

        $customerIds = array_column($data, 'customer_id');
        $this->assertContains($customerA->user_id, $customerIds);
        $this->assertContains($customerB->user_id, $customerIds);

    }

    public function test_admin_orders_are_paginated(): void
    {
        $this->seedRoles();
        $admin = $this->admin();
        $customer = $this->customer();

        Order::factory()->count(3)->create(['customer_id' => $customer->user_id]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/orders?per_page=2')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_customer_orders_endpoint_only_returns_own_orders(): void
    {
        $this->seedRoles();
        $customerA = $this->customer();
        $customerB = $this->customer();

        Order::factory()->create(['customer_id' => $customerA->user_id]);
        Order::factory()->create(['customer_id' => $customerB->user_id]);

        $response = $this->actingAs($customerA, 'sanctum')->getJson('/api/v1/orders');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertSame($customerA->user_id, $response->json('data.0.customer_id'));
    }

    public function test_admin_orders_filters_search_payment_shipment_and_status(): void
    {
        $this->seedRoles();
        $admin = $this->admin();
        $customer = $this->customer();
        $customer->update(['name' => 'Search Customer']);

        $matching = Order::factory()->create([
            'customer_id' => $customer->user_id,
            'order_number' => 'OG-SEARCH-001',
            'order_status' => 'processing',
        ]);
        Payment::factory()->create(['order_id' => $matching->order_id, 'payment_status' => 'paid']);
        Shipment::factory()->create(['order_id' => $matching->order_id, 'shipment_status' => 'in_transit']);
        OrderItem::factory()->create(['order_id' => $matching->order_id, 'product_name_snapshot' => 'Laptop Admin']);

        $other = Order::factory()->create(['customer_id' => $customer->user_id, 'order_status' => 'pending_payment', 'order_number' => 'OG-OTHER-001']);
        Payment::factory()->create(['order_id' => $other->order_id, 'payment_status' => 'pending']);

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/orders?search=Laptop+Admin')
            ->assertStatus(200)->assertJsonCount(1, 'data')->assertJsonPath('data.0.order_id', $matching->order_id);
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/orders?search=Search+Customer')
            ->assertStatus(200)->assertJsonFragment(['order_id' => $matching->order_id]);
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/orders?order_status=processing&payment_status=paid&shipment_status=in_transit')
            ->assertStatus(200)->assertJsonCount(1, 'data')->assertJsonPath('data.0.order_id', $matching->order_id);
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/orders?status=pending_payment&payment_status=pending')
            ->assertStatus(200)->assertJsonCount(1, 'data')->assertJsonPath('data.0.order_id', $other->order_id);
    }

    public function test_admin_order_stats_are_accurate_and_define_revenue(): void
    {
        $this->seedRoles();
        $admin = $this->admin();
        $customer = $this->customer();

        Order::factory()->create(['customer_id' => $customer->user_id, 'order_status' => 'pending_payment', 'total_amount' => 10000]);
        Order::factory()->create(['customer_id' => $customer->user_id, 'order_status' => 'paid', 'total_amount' => 100000]);
        Order::factory()->create(['customer_id' => $customer->user_id, 'order_status' => 'processing', 'total_amount' => 200000]);
        Order::factory()->create(['customer_id' => $customer->user_id, 'order_status' => 'shipped', 'total_amount' => 300000]);
        Order::factory()->create(['customer_id' => $customer->user_id, 'order_status' => 'delivered', 'total_amount' => 400000]);
        Order::factory()->create(['customer_id' => $customer->user_id, 'order_status' => 'completed', 'total_amount' => 500000]);
        Order::factory()->create(['customer_id' => $customer->user_id, 'order_status' => 'cancelled', 'total_amount' => 600000]);
        Order::factory()->create(['customer_id' => $customer->user_id, 'order_status' => 'refunded', 'total_amount' => 700000]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/orders/stats')
            ->assertStatus(200)
            ->assertJsonPath('data.total_orders', 8)
            ->assertJsonPath('data.pending_payment', 1)
            ->assertJsonPath('data.processing', 2)
            ->assertJsonPath('data.delivered', 2)
            ->assertJsonPath('data.revenue', 1500000);
    }

    public function test_admin_cancellation_before_shipping_restores_stock_once(): void
    {
        $this->seedRoles();
        $admin = $this->admin();
        $customer = $this->customer();
        $product = Product::factory()->create(['stock' => 0]);
        $order = Order::factory()->create(['customer_id' => $customer->user_id, 'order_status' => 'paid']);
        OrderItem::factory()->create([
            'order_id' => $order->order_id,
            'product_id' => $product->product_id,
            'quantity' => 2,
        ]);

        $payload = ['status' => 'cancelled', 'note' => 'Cancel before shipping'];

        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/orders/{$order->order_id}/status", $payload)->assertStatus(200);
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertSame('cancelled', $order->fresh()->order_status);

        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/orders/{$order->order_id}/status", $payload)->assertStatus(200);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_admin_order_listing_filters_render(): void
    {
        $this->seedRoles();
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'web')->get(route('admin.orders'));
        $response->assertStatus(200);
        $response->assertSee('id="admin-order-search"', false);
        $response->assertSee('id="admin-order-status"', false);
        $response->assertSee('id="admin-payment-status"', false);
        $response->assertSee('id="admin-shipment-status"', false);
        $response->assertSee('id="admin-order-pagination"', false);
        $rendered = $response->getContent();
        $this->assertStringContainsString("delivered: 'Pesanan tiba'", $rendered);
        $this->assertStringContainsString("completed: 'Selesai'", $rendered);
        $this->assertStringNotContainsString("delivered: 'Selesai'", $rendered);
    }

    public function test_admin_order_detail_renders_customer_items_payment_shipment_status_and_shipment_form(): void
    {
        $this->seedRoles();
        $admin = $this->admin();
        $order = Order::factory()->create(['order_status' => 'paid', 'customer_note' => 'Bungkus rapi.']);
        OrderItem::factory()->create(['order_id' => $order->order_id, 'product_name_snapshot' => 'Laptop Admin']);
        Payment::factory()->create(['order_id' => $order->order_id, 'payment_status' => 'paid']);
        Shipment::factory()->create(['order_id' => $order->order_id, 'shipment_status' => 'label_created']);

        $response = $this->actingAs($admin, 'web')->get(route('admin.orders.detail', $order));
        $response->assertStatus(200);
        $response->assertSee('id="admin-order-detail"', false);
        $response->assertSee('id="admin-order-status-form"', false);
        $response->assertSee('id="create-shipment-form"', false); // order_status paid can create another only if no existing shipment; rendered source still checks runtime
        $response->assertSee('.sync-shipment', false);
        $response->assertSee('.cancel-shipment', false);
        $response->assertSee('product_name_snapshot', false);
    }

    public function test_admin_orders_returns_403_for_customer(): void
    {
        $this->seedRoles();
        $customer = $this->customer();

        $this->actingAs($customer, 'sanctum')->getJson('/api/v1/admin/orders')->assertStatus(403);
    }

    public function test_admin_orders_returns_401_when_unauthenticated(): void
    {
        $this->getJson('/api/v1/admin/orders')->assertStatus(401);
    }
}
