<?php

namespace Tests\Feature;

use App\Models\Orders\Order;
use App\Models\Users\User;
use Database\Seeders\RoleSeeder;
use Tests\TestCase;

class OrderStatusAuthorizationTest extends TestCase
{
    private function seedRoles(): void
    {
        $this->seed(RoleSeeder::class);
    }

    private function customer(): User
    {
        return User::factory()->create(['role_id' => 2, 'account_status' => User::STATUS_ACTIVE]);
    }

    public function test_admin_can_update_order_status(): void
    {
        $this->seedRoles();
        $admin = User::factory()->create(['role_id' => 1, 'account_status' => User::STATUS_ACTIVE]);
        $order = Order::factory()->create(['customer_id' => $this->customer()->user_id, 'order_status' => 'pending_payment']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/orders/{$order->order_id}/status", ['status' => 'paid'])
            ->assertStatus(200)
            ->assertJsonPath('data.order_status', 'paid');

        $this->assertDatabaseHas('orders', ['order_id' => $order->order_id, 'order_status' => 'paid']);
    }

    public function test_admin_status_change_records_single_history_entry(): void
    {
        $this->seedRoles();
        $admin = User::factory()->create(['role_id' => 1, 'account_status' => User::STATUS_ACTIVE]);
        $order = Order::factory()->create(['customer_id' => $this->customer()->user_id, 'order_status' => 'pending_payment']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/orders/{$order->order_id}/status", ['status' => 'paid', 'note' => 'ok'])
            ->assertStatus(200);

        $this->assertDatabaseCount('order_status_histories', 1);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->order_id,
            'new_status' => 'paid',
            'user_id' => $admin->user_id,
        ]);
    }

    public function test_cancelled_order_cannot_be_reopened_to_paid(): void
    {
        $this->seedRoles();
        $admin = User::factory()->create(['role_id' => 1, 'account_status' => User::STATUS_ACTIVE]);
        $order = Order::factory()->create(['customer_id' => $this->customer()->user_id, 'order_status' => 'cancelled']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/orders/{$order->order_id}/status", ['status' => 'paid'])
            ->assertStatus(200);

        $this->assertDatabaseHas('orders', ['order_id' => $order->order_id, 'order_status' => 'cancelled']);
        $this->assertDatabaseMissing('order_status_histories', ['order_id' => $order->order_id, 'new_status' => 'paid']);
    }

    public function test_customer_cannot_update_own_order_status(): void
    {
        $this->seedRoles();
        $customer = $this->customer();
        $order = Order::factory()->create(['customer_id' => $customer->user_id]);

        $this->actingAs($customer, 'sanctum')
            ->patchJson("/api/v1/orders/{$order->order_id}/status", ['status' => 'paid'])
            ->assertStatus(403);
    }

    public function test_customer_cannot_update_another_users_order_status(): void
    {
        $this->seedRoles();
        $customer = $this->customer();
        $order = Order::factory()->create(['customer_id' => $this->customer()->user_id]);

        $this->actingAs($customer, 'sanctum')
            ->patchJson("/api/v1/orders/{$order->order_id}/status", ['status' => 'paid'])
            ->assertStatus(403);
    }

    public function test_update_status_returns_401_when_unauthenticated(): void
    {
        $this->seedRoles();
        $order = Order::factory()->create(['customer_id' => $this->customer()->user_id]);

        $this->patchJson("/api/v1/orders/{$order->order_id}/status", ['status' => 'paid'])->assertStatus(401);
    }

    public function test_update_status_returns_422_for_invalid_status(): void
    {
        $this->seedRoles();
        $admin = User::factory()->create(['role_id' => 1, 'account_status' => User::STATUS_ACTIVE]);
        $order = Order::factory()->create(['customer_id' => $this->customer()->user_id]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/orders/{$order->order_id}/status", ['status' => 'not_a_status'])
            ->assertStatus(422);
    }
}
