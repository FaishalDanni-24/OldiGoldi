<?php

namespace Tests\Feature;

use App\Models\Orders\Order;
use App\Models\Products\Product;
use App\Models\Products\ProductImage;
use App\Models\Shipments\Shipment;
use App\Models\Users\Address;
use App\Models\Users\User;
use App\Services\OrderStatusService;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Simplified user flow:
 * 1. Homepage (public)
 * 2. Explore + detail (public)
 * 3. Login/register when ordering
 * 4. Authorized by role_id
 * 5. Cart -> checkout -> (paid, simulated) -> shipment -> tracking
 *    No live DOKU/Biteship; external HTTP via Http::fake.
 */
class UserFlowTest extends TestCase
{
    private function fakeExternalApis(): void
    {
        config([
            'services.payment_gateway.client_id' => 'test-client',
            'services.payment_gateway.secret_key' => 'test-secret',
            'services.payment_gateway.base_url' => 'https://api-sandbox.doku.com',
            'services.payment_gateway.currency' => 'IDR',
            'services.tracking.api_key' => 'test-key',
            'services.tracking.base_url' => 'https://api.biteship.com',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api-sandbox.doku.com/*' => Http::response(
                ['response' => ['payment' => ['url' => 'https://sandbox.doku.com/pay/123', 'token_id' => 'tok-123']]], 200),
            'https://api.biteship.com/v1/orders' => Http::response(
                ['id' => 'ord_123', 'status' => 'confirmed', 'courier' => ['tracking_id' => 'trk_123', 'waybill_id' => 'WAY-123', 'company' => 'jne', 'name' => 'JNE']], 200),
            'https://api.biteship.com/v1/trackings/*' => Http::response(
                ['id' => 'trk_123', 'status' => 'delivered', 'waybill_id' => 'WAY-123', 'history' => [
                    ['status' => 'in_transit', 'note' => 'transit', 'updated_at' => now()->subHour()->toIso8601String()],
                    ['status' => 'delivered', 'note' => 'delivered', 'updated_at' => now()->toIso8601String()],
                ]], 200),
        ]);
    }

    public function test_about_page_is_available_and_navbar_links_to_it(): void
    {
        $about = $this->get(route('about'));
        $about->assertStatus(200);
        $about->assertSee('class="about-page"', false);
        $about->assertSee('Tentang Kami');

        $this->get(route('home'))->assertSee('href="'.route('about').'"', false);
    }

    public function test_explore_keeps_search_bar_without_recommendation_dropdown(): void
    {
        $response = $this->get('/explore');
        $response->assertStatus(200);
        $response->assertSee('id="explore-search"', false);
        $response->assertDontSee('Saran pencarian');
        $response->assertDontSee('search-suggest');
        $response->assertDontSee('macbook pro m1');
    }

    public function test_detail_renders_customer_note_textarea_instead_of_protection_options(): void
    {
        $product = Product::factory()->create();

        $response = $this->get('/detail/'.$product->product_id);
        $response->assertStatus(200);
        $response->assertSee('Catatan pesanan');
        $this->assertSame(1, substr_count(strtolower($response->getContent()), 'catatan pesanan'));
        $response->assertSee('name="customer_note"', false);
        $response->assertSee('<textarea', false);
        $response->assertDontSee('Pilih perlindungan');
    }

    public function test_products_include_first_available_image_when_no_primary_image_exists(): void
    {
        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 1]);
        ProductImage::factory()->create([
            'product_id' => $product->product_id,
            'image_url' => 'https://example.test/fallback.jpg',
            'is_primary' => false,
        ]);

        $response = $this->getJson('/api/v1/products?product_status=active&in_stock=true&search='.urlencode($product->product_name));
        $response->assertStatus(200);
        $products = $response->json('data.data') ?? $response->json('data');
        $matching = collect($products)->firstWhere('product_id', $product->product_id);

        $this->assertNotNull($matching);
        $this->assertNull($matching['primary_image']);
        $this->assertSame('https://example.test/fallback.jpg', $matching['images'][0]['image_url']);
    }

    public function test_products_can_filter_search_active_stock_and_include_primary_image(): void
    {
        $matching = Product::factory()->create([
            'product_name' => 'Laptop Rakitan Kantor',
            'product_status' => 'active',
            'stock' => 2,
        ]);
        Product::factory()->create(['product_name' => 'Laptop Rakitan Rusak', 'product_status' => 'inactive', 'stock' => 2]);
        Product::factory()->create(['product_name' => 'Laptop Rakitan Habis', 'product_status' => 'active', 'stock' => 0]);
        Product::factory()->create(['product_name' => 'Kamera Dokumentasi', 'product_status' => 'active', 'stock' => 2]);

        $image = ProductImage::factory()->create([
            'product_id' => $matching->product_id,
            'image_url' => 'https://example.test/laptop.jpg',
            'is_primary' => true,
        ]);

        $response = $this->getJson('/api/v1/products?search=Rakitan&product_status=active&in_stock=true');
        $response->assertStatus(200);
        $products = $response->json('data.data') ?? $response->json('data');

        $this->assertCount(1, $products);
        $this->assertSame('Laptop Rakitan Kantor', $products[0]['product_name']);
        $this->assertSame($image->image_url, $products[0]['primary_image']['image_url']);
    }

    public function test_full_user_flow_homepage_to_tracking(): void
    {
        $this->seed(RoleSeeder::class);
        $this->fakeExternalApis();
        Notification::fake();

        $product = Product::factory()->create(['product_status' => 'active', 'stock' => 5, 'price' => 100000]);

        // --- Step 1: homepage (public) ---
        $this->get('/')->assertStatus(200);
        $this->getJson('/api/v1/products')->assertStatus(200);

        // --- Step 2: explore + detail (public) ---
        $this->get('/explore')->assertStatus(200);
        $this->get('/detail/'.$product->product_id)->assertStatus(200);
        $this->getJson('/api/v1/products/'.$product->product_id)->assertStatus(200);

        // Ordering requires authentication first.
        $this->postJson('/api/v1/cart/items', ['product_id' => $product->product_id, 'quantity' => 1])->assertStatus(401);
        $this->postJson('/api/v1/checkout', [])->assertStatus(401);

        // --- Step 3: register / login ---
        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'Flow User', 'email' => 'flow@example.com',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertStatus(201);
        $token = $register->json('token');
        $this->assertNotNull($token);

        $auth = ['Authorization' => 'Bearer '.$token];

        // --- Step 4: authenticated + role_id authorization ---
        $me = $this->getJson('/api/v1/auth/me', $auth)->assertStatus(200);
        $this->assertSame(2, (int) $me->json('data.role_id')); // customer
        $this->assertSame('customer', $me->json('data.role.role_name'));

        // customer (role_id=2) cannot access admin
        $this->getJson('/api/v1/admin/orders', $auth)->assertStatus(403);

        $user = User::where('email', 'flow@example.com')->firstOrFail();
        $address = Address::factory()->create(['user_id' => $user->user_id, 'postal_code' => '12440']);

        // --- Step 5: ordering flow ---
        // save to cart
        $this->postJson('/api/v1/cart/items', ['product_id' => $product->product_id, 'quantity' => 2], $auth)->assertStatus(201);
        $this->getJson('/api/v1/cart', $auth)->assertStatus(200);
        $this->assertEquals(5, $product->fresh()->stock); // cart does not decrement; stock checked at checkout

        // checkout (public browsing unaffected; checkout itself requires auth)
        $checkout = $this->postJson('/api/v1/checkout', ['address_id' => $address->address_id], $auth);
        $checkout->assertStatus(201)->assertJsonPath('data.order_status', 'pending_payment');

        $order = Order::where('customer_id', $user->user_id)->firstOrFail();
        $this->assertEquals(200000, (int) $order->total_amount); // integer IDR, server-side
        $this->assertEquals(3, $product->fresh()->stock); // stock decremented at checkout (5 - 2)

        // shipping address preserved from owned address (not emptied)
        $this->assertSame($address->address_line, $order->shipping_address_line);

        // payment (existing pending; no second live DOKU call)
        $this->postJson('/api/v1/orders/'.$order->order_id.'/payments', [], $auth)->assertStatus(200);

        // --- Simulate payment -> paid (no live DOKU sandbox) ---
        app(OrderStatusService::class)->transition($order->fresh(), Order::STATUS_PAID, $user, 'simulated payment');
        $order->fresh()->payment?->markPaid();
        $this->assertDatabaseHas('orders', ['order_id' => $order->order_id, 'order_status' => 'paid']);

        // my orders (role-scoped, own)
        $this->getJson('/api/v1/orders', $auth)->assertStatus(200);
        $this->getJson('/api/v1/orders/'.$order->order_id, $auth)->assertStatus(200);

        // shipment -> shipped (Biteship Http::fake)
        $this->postJson('/api/v1/orders/'.$order->order_id.'/shipment', [
            'courier_company' => 'jne', 'courier_type' => 'reg',
        ], $auth)->assertStatus(201);
        $this->assertDatabaseHas('orders', ['order_id' => $order->order_id, 'order_status' => 'shipped']);

        $shipment = Shipment::where('order_id', $order->order_id)->firstOrFail();

        // tracking (API-level) -> delivered
        $this->postJson('/api/v1/shipments/'.$shipment->shipment_id.'/track', [], $auth)->assertStatus(200);
        $this->assertDatabaseHas('shipments', ['shipment_id' => $shipment->shipment_id, 'shipment_status' => 'delivered']);
        $this->assertDatabaseHas('orders', ['order_id' => $order->order_id, 'order_status' => 'delivered']);
        $this->getJson('/api/v1/shipments/'.$shipment->shipment_id.'/tracking-events', $auth)->assertStatus(200);
    }
}
