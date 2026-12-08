<?php

namespace Tests\Feature;

use App\Models\Orders\Order;
use App\Models\Products\Product;
use App\Models\Users\Address;
use App\Models\Users\Role;
use App\Models\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        $role = Role::factory()->create(['role_name' => 'customer']);

        return User::factory()->create(['role_id' => $role->role_id, 'account_status' => 'active']);
    }

    public function test_checkout_requires_auth(): void
    {
        $this->postJson('/api/v1/checkout', [])->assertStatus(401);
    }

    public function test_checkout_with_empty_cart_fails(): void
    {
        $user = $this->customer();
        $address = Address::factory()->create(['user_id' => $user->user_id]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $address->address_id,
        ])->assertStatus(422);
    }

    public function test_checkout_address_can_be_created_and_reused_for_checkout(): void
    {
        $user = $this->customer();
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 100000]);

        $addressRes = $this->actingAs($user, 'sanctum')->postJson('/api/v1/addresses', [
            'address_label' => 'Rumah',
            'recipient_name' => 'Customer Test',
            'recipient_phone' => '081234567890',
            'address_line' => 'Jl. Pengujian No. 1',
            'district' => 'Coblong',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'postal_code' => '40132',
            'is_default' => true,
        ])->assertStatus(201);

        $addressId = $addressRes->json('data.address_id');
        $this->assertNotNull($addressId);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/addresses')
            ->assertStatus(200)
            ->assertJsonFragment([
                'address_id' => $addressId,
                'recipient_name' => 'Customer Test',
                'address_line' => 'Jl. Pengujian No. 1',
                'city' => 'Bandung',
                'is_default' => true,
            ]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/cart/items', [
            'product_id' => $product->product_id,
            'quantity' => 1,
        ])->assertStatus(201);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $addressId,
        ])->assertStatus(201);

        $this->assertDatabaseHas('orders', [
            'customer_id' => $user->user_id,
            'address_id' => $addressId,
        ]);
    }

    public function test_checkout_total_is_subtotal_with_zero_shipping_and_discount(): void
    {
        $user = $this->customer();
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 125000]);
        $address = Address::factory()->create(['user_id' => $user->user_id]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/cart/items', [
            'product_id' => $product->product_id,
            'quantity' => 2,
        ])->assertStatus(201);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $address->address_id,
            'shipping_cost' => 49000,
            'discount_amount' => 19000,
        ])->assertStatus(201);

        $this->assertSame(250000, (int) round((float) $response->json('data.subtotal')));
        $this->assertSame(0, (int) round((float) $response->json('data.shipping_cost')));
        $this->assertSame(0, (int) round((float) $response->json('data.discount_amount')));
        $this->assertSame(250000, (int) round((float) $response->json('data.total_amount')));
    }

    public function test_checkout_accepts_customer_note(): void
    {
        $user = $this->customer();
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 100000]);
        $address = Address::factory()->create(['user_id' => $user->user_id]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/cart/items', [
            'product_id' => $product->product_id,
            'quantity' => 1,
        ])->assertStatus(201);

        $note = 'Tolong bungkus rapi dan kirim sore.';
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $address->address_id,
            'customer_note' => $note,
        ])->assertStatus(201)->assertJsonPath('data.customer_note', $note);

        $this->assertDatabaseHas('orders', [
            'customer_id' => $user->user_id,
            'customer_note' => $note,
        ]);
    }

    public function test_checkout_creates_order_and_payment(): void
    {
        $user = $this->customer();
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 100000]);
        $address = Address::factory()->create(['user_id' => $user->user_id]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/cart/items', [
            'product_id' => $product->product_id,
            'quantity' => 2,
        ])->assertStatus(201);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $address->address_id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.order_status', 'pending_payment');

        $this->assertDatabaseHas('orders', [
            'customer_id' => $user->user_id,
            'total_amount' => 200000,
        ]);
        $this->assertDatabaseHas('payments', [
            'payment_status' => 'pending',
        ]);
        $this->assertEquals(3, $product->fresh()->stock);
    }

    public function test_customer_can_list_and_view_orders(): void
    {
        $user = $this->customer();
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 100000]);
        $address = Address::factory()->create(['user_id' => $user->user_id]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/cart/items', [
            'product_id' => $product->product_id,
            'quantity' => 1,
        ]);
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $address->address_id,
        ]);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/orders')
            ->assertStatus(200);

        $orderId = Order::where('customer_id', $user->user_id)->first()->order_id;
        $this->actingAs($user, 'sanctum')->getJson("/api/v1/orders/{$orderId}")
            ->assertStatus(200);
    }
}
