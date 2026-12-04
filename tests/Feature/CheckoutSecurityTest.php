<?php

namespace Tests\Feature;

use App\Models\Products\Product;
use App\Models\Users\Address;
use App\Models\Users\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutSecurityTest extends TestCase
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

    private function addToCart(User $user, Product $product, int $quantity): void
    {
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/cart/items', [
            'product_id' => $product->product_id,
            'quantity' => $quantity,
        ])->assertStatus(201);
    }

    public function test_checkout_totals_are_recomputed_server_side_in_integer_idr(): void
    {
        $this->seedRoles();
        $this->fakeDoku();
        $user = $this->customer();
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 100000]);
        $address = Address::factory()->create(['user_id' => $user->user_id]);

        $this->addToCart($user, $product, 2);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $address->address_id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.subtotal', '200000.00')
            ->assertJsonPath('data.shipping_cost', '0.00')
            ->assertJsonPath('data.discount_amount', '0.00')
            ->assertJsonPath('data.total_amount', '200000.00');

        $this->assertDatabaseHas('orders', ['customer_id' => $user->user_id, 'total_amount' => 200000]);

        // Payment created with integer IDR amount; DOKU called via Http::fake (no real API).
        $this->assertDatabaseHas('payments', ['payment_status' => 'pending', 'amount' => 200000]);
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api-sandbox.doku.com')
                && $request['order']['currency'] === 'IDR'
                && $request['order']['amount'] === 200000;
        });
        Http::assertSentCount(1);
    }

    public function test_checkout_ignores_client_supplied_shipping_cost_and_discount_amount(): void
    {
        $this->seedRoles();
        $this->fakeDoku();
        $user = $this->customer();
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 100000]);
        $address = Address::factory()->create(['user_id' => $user->user_id]);

        $this->addToCart($user, $product, 1);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $address->address_id,
            'shipping_cost' => 0,
            'discount_amount' => 999999,
        ])->assertStatus(201)
            ->assertJsonPath('data.total_amount', '100000.00')
            ->assertJsonPath('data.discount_amount', '0.00');

        $this->assertDatabaseHas('orders', ['total_amount' => 100000, 'discount_amount' => 0]);
    }

    public function test_checkout_rejects_address_owned_by_another_user(): void
    {
        $this->seedRoles();
        $this->fakeDoku();
        $user = $this->customer();
        $other = $this->customer();
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 100000]);
        $otherAddress = Address::factory()->create(['user_id' => $other->user_id]);

        $this->addToCart($user, $product, 1);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $otherAddress->address_id,
        ])->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_rejects_insufficient_stock_and_does_not_oversell(): void
    {
        $this->seedRoles();
        $this->fakeDoku();
        $user = $this->customer();
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 1, 'price' => 100000]);
        $address = Address::factory()->create(['user_id' => $user->user_id]);

        // Try to add more than stock; cart may accept, checkout must reject.
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/cart/items', [
            'product_id' => $product->product_id,
            'quantity' => 5,
        ]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $address->address_id,
        ])->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
        $this->assertEquals(1, $product->fresh()->stock);
        Http::assertNothingSent();
    }

    public function test_checkout_rejects_inactive_product(): void
    {
        $this->seedRoles();
        $this->fakeDoku();
        $user = $this->customer();
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 100000]);
        $address = Address::factory()->create(['user_id' => $user->user_id]);

        $this->addToCart($user, $product, 1);

        // Product becomes inactive between add-to-cart and checkout.
        $product->forceFill(['product_status' => 'inactive'])->save();

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $address->address_id,
        ])->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_returns_502_and_rolls_back_when_doku_fails(): void
    {
        $this->seedRoles();
        $user = $this->customer();
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 100000]);
        $address = Address::factory()->create(['user_id' => $user->user_id]);

        config([
            'services.payment_gateway.client_id' => 'test-client',
            'services.payment_gateway.secret_key' => 'test-secret',
            'services.payment_gateway.base_url' => 'https://api-sandbox.doku.com',
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://api-sandbox.doku.com/*' => Http::response(['message' => 'boom'], 500)]);

        $this->addToCart($user, $product, 1);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/checkout', [
            'address_id' => $address->address_id,
        ])->assertStatus(502);

        // Order + payment rolled back; stock restored.
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertEquals(5, $product->fresh()->stock);
    }
}
