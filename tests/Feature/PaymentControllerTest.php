<?php

namespace Tests\Feature;

use App\Models\Orders\Order;
use App\Models\Users\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentControllerTest extends TestCase
{
    private function seedRoles(): void
    {
        $this->seed(RoleSeeder::class);
    }

    private function customer(): User
    {
        return User::factory()->create(['role_id' => 2, 'account_status' => User::STATUS_ACTIVE]);
    }

    private function fakeDoku(): void
    {
        config([
            'services.payment_gateway.client_id' => 'test-client',
            'services.payment_gateway.secret_key' => 'test-secret',
            'services.payment_gateway.base_url' => 'https://api-sandbox.doku.com',
            'services.payment_gateway.currency' => 'IDR',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api-sandbox.doku.com/*' => Http::response([
                'response' => ['payment' => ['url' => 'https://sandbox.doku.com/pay/123', 'token_id' => 'tok-123']],
            ], 200),
        ]);
    }

    public function test_payment_uses_route_order_not_body_order_id(): void
    {
        $this->seedRoles();
        $this->fakeDoku();
        $user = $this->customer();
        $routeOrder = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'pending_payment']);
        $otherOrder = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'pending_payment']);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$routeOrder->order_id}/payments", [
                'order_id' => $otherOrder->order_id, // must be ignored
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('payments', ['order_id' => $routeOrder->order_id, 'payment_status' => 'pending']);
        $this->assertDatabaseMissing('payments', ['order_id' => $otherOrder->order_id]);
    }

    public function test_payment_does_not_require_body_order_id(): void
    {
        $this->seedRoles();
        $this->fakeDoku();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'pending_payment']);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$order->order_id}/payments", [])
            ->assertStatus(201);

        $this->assertDatabaseHas('payments', ['order_id' => $order->order_id]);
    }

    public function test_cannot_create_payment_for_another_users_order(): void
    {
        $this->seedRoles();
        $this->fakeDoku();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $this->customer()->user_id, 'order_status' => 'pending_payment']);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$order->order_id}/payments", ['order_id' => $order->order_id])
            ->assertStatus(403);

        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    public function test_payment_requires_authentication(): void
    {
        $this->seedRoles();
        $order = Order::factory()->create(['customer_id' => $this->customer()->user_id, 'order_status' => 'pending_payment']);

        $this->postJson("/api/v1/orders/{$order->order_id}/payments", ['order_id' => $order->order_id])->assertStatus(401);
    }

    public function test_existing_pending_payment_is_returned_without_new_doku_call(): void
    {
        $this->seedRoles();
        $this->fakeDoku();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'pending_payment']);
        $order->payment()->create(['provider' => 'doku', 'amount' => $order->total_amount, 'payment_status' => 'pending']);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$order->order_id}/payments", [])
            ->assertStatus(200);

        Http::assertNothingSent();
        $this->assertDatabaseCount('payments', 1);
    }
}
