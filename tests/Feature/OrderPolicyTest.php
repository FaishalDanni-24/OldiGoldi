<?php

namespace Tests\Feature;

use App\Models\Orders\Order;
use App\Models\Users\User;
use Database\Seeders\RoleSeeder;
use Tests\TestCase;

class OrderPolicyTest extends TestCase
{
    private function seedRoles(): void
    {
        $this->seed(RoleSeeder::class);
    }

    private function customer(): User
    {
        return User::factory()->create(['role_id' => 2, 'account_status' => User::STATUS_ACTIVE]);
    }

    public function test_order_policy_view_matrix(): void
    {
        $this->seedRoles();
        $owner = $this->customer();
        $other = $this->customer();
        $admin = User::factory()->create(['role_id' => 1, 'account_status' => User::STATUS_ACTIVE]);
        $order = Order::factory()->create(['customer_id' => $owner->user_id]);

        $this->assertTrue($owner->can('view', $order));
        $this->assertFalse($other->can('view', $order));
        $this->assertTrue($admin->can('view', $order));
    }

    public function test_order_policy_cancel_matrix(): void
    {
        $this->seedRoles();
        $owner = $this->customer();
        $other = $this->customer();
        $admin = User::factory()->create(['role_id' => 1, 'account_status' => User::STATUS_ACTIVE]);
        $order = Order::factory()->create(['customer_id' => $owner->user_id]);

        $this->assertTrue($owner->can('cancel', $order));
        $this->assertFalse($other->can('cancel', $order));
        $this->assertTrue($admin->can('cancel', $order));
    }

    public function test_order_policy_update_is_admin_only(): void
    {
        $this->seedRoles();
        $owner = $this->customer();
        $other = $this->customer();
        $admin = User::factory()->create(['role_id' => 1, 'account_status' => User::STATUS_ACTIVE]);
        $order = Order::factory()->create(['customer_id' => $owner->user_id]);

        $this->assertFalse($owner->can('update', $order));
        $this->assertFalse($other->can('update', $order));
        $this->assertTrue($admin->can('update', $order));
    }

    public function test_customer_cannot_view_another_users_order(): void
    {
        $this->seedRoles();
        $owner = $this->customer();
        $other = $this->customer();
        $order = Order::factory()->create(['customer_id' => $owner->user_id]);

        $this->actingAs($other, 'sanctum')
            ->getJson("/api/v1/orders/{$order->order_id}")
            ->assertStatus(403);

        $this->actingAs($other, 'sanctum')
            ->getJson("/api/v1/orders/{$order->order_id}/items")
            ->assertStatus(403);

        $this->actingAs($other, 'sanctum')
            ->getJson("/api/v1/orders/{$order->order_id}/status-history")
            ->assertStatus(403);
    }
}
