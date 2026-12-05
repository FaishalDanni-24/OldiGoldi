<?php

namespace Tests\Feature;

use App\Models\Orders\Order;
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
