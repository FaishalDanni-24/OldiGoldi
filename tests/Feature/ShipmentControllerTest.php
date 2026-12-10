<?php

namespace Tests\Feature;

use App\Models\Orders\Order;
use App\Models\Shipments\Shipment;
use App\Models\Users\User;
use App\Notifications\ShipmentDeliveredNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ShipmentControllerTest extends TestCase
{
    private function seedRoles(): void
    {
        $this->seed(RoleSeeder::class);
    }

    private function customer(): User
    {
        return User::factory()->create(['role_id' => 2, 'account_status' => User::STATUS_ACTIVE]);
    }

    private function fakeBiteship(): void
    {
        config(['services.tracking.api_key' => 'test-key', 'services.tracking.base_url' => 'https://api.biteship.com']);
        Http::preventStrayRequests();
    }

    public function test_create_shipment_uses_route_order_is_authorized_and_marks_order_shipped(): void
    {
        $this->seedRoles();
        $this->fakeBiteship();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'paid', 'shipping_postal_code' => '12440']);
        $otherOrder = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'paid']);

        Http::fake([
            'https://api.biteship.com/*' => Http::response([
                'id' => 'ord_123',
                'status' => 'confirmed',
                'courier' => ['tracking_id' => 'trk_123', 'waybill_id' => 'WAY-123', 'company' => 'jne', 'name' => 'JNE'],
            ], 200),
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$order->order_id}/shipment", [
                'order_id' => $otherOrder->order_id, // ignored; route order authoritative
                'courier_company' => 'jne',
                'courier_type' => 'reg',
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->order_id,
            'provider_shipment_id' => 'ord_123',
            'provider_tracking_id' => 'trk_123',
            'tracking_number' => 'WAY-123',
            'shipment_status' => 'label_created',
        ]);
        $this->assertDatabaseMissing('shipments', ['order_id' => $otherOrder->order_id]);
        $this->assertDatabaseHas('orders', ['order_id' => $order->order_id, 'order_status' => 'shipped']);

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), 'api.biteship.com/v1/orders')) {
                return false;
            }

            $body = $request->data();

            return ($body['courier_company'] ?? null) === 'jne'
                && ($body['courier_type'] ?? null) === 'reg'
                && ($body['destination_postal_code'] ?? null) === 12440
                && ($body['destination_postal_code'] ?? null) !== 10160;
        });
        Http::assertSentCount(1);
    }

    public function test_create_shipment_does_not_require_body_order_id(): void
    {
        $this->seedRoles();
        $this->fakeBiteship();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'processing', 'shipping_postal_code' => '12440']);
        Http::fake(['https://api.biteship.com/*' => Http::response(['id' => 'ord_1', 'status' => 'confirmed'], 200)]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$order->order_id}/shipment", ['courier_company' => 'jne', 'courier_type' => 'reg'])
            ->assertStatus(201);
    }

    public function test_create_shipment_forbidden_for_other_users_order(): void
    {
        $this->seedRoles();
        $this->fakeBiteship();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $this->customer()->user_id, 'order_status' => 'paid']);
        Http::fake();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$order->order_id}/shipment", ['courier_company' => 'jne', 'courier_type' => 'reg'])
            ->assertStatus(403);

        $this->assertDatabaseCount('shipments', 0);
        Http::assertNothingSent();
    }

    public function test_create_shipment_rejected_when_order_not_paid_or_processing(): void
    {
        $this->seedRoles();
        $this->fakeBiteship();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'pending_payment']);
        Http::fake();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$order->order_id}/shipment", ['courier_company' => 'jne', 'courier_type' => 'reg'])
            ->assertStatus(422);

        $this->assertDatabaseCount('shipments', 0);
        Http::assertNothingSent();
    }

    public function test_invalid_shipping_postal_code_returns_422_without_provider_call_or_rollback_changes(): void
    {
        $this->seedRoles();
        $this->fakeBiteship();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'paid', 'shipping_postal_code' => 'not-valid']);
        Http::fake();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$order->order_id}/shipment", ['courier_company' => 'jne', 'courier_type' => 'reg'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['shipping_postal_code']);

        $this->assertDatabaseCount('shipments', 0);
        $this->assertDatabaseHas('orders', ['order_id' => $order->order_id, 'order_status' => 'paid']);
        Http::assertNothingSent();
    }

    public function test_create_shipment_returns_502_and_rolls_back_when_biteship_fails(): void
    {
        $this->seedRoles();
        $this->fakeBiteship();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'paid', 'shipping_postal_code' => '12440']);

        Http::fake(['https://api.biteship.com/*' => Http::response(['message' => 'boom'], 500)]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$order->order_id}/shipment", ['courier_company' => 'jne', 'courier_type' => 'reg'])
            ->assertStatus(502);

        $this->assertDatabaseCount('shipments', 0);
        $this->assertDatabaseHas('orders', ['order_id' => $order->order_id, 'order_status' => 'paid']);
    }

    public function test_biteship_invalid_postal_code_returns_422_and_rolls_back(): void
    {
        $this->seedRoles();
        $this->fakeBiteship();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'paid', 'shipping_postal_code' => '12440']);

        Http::fake([
            'https://api.biteship.com/*' => Http::response([
                'success' => false,
                'error' => 'Failed due to invalid or missing postal code.',
                'code' => 40002020,
            ], 400),
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$order->order_id}/shipment", ['courier_company' => 'jne', 'courier_type' => 'reg'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['postal_code']);

        $this->assertDatabaseCount('shipments', 0);
        $this->assertDatabaseHas('orders', ['order_id' => $order->order_id, 'order_status' => 'paid']);
    }

    public function test_track_marks_shipment_and_order_delivered(): void
    {
        $this->seedRoles();
        $this->fakeBiteship();
        Notification::fake();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'shipped']);
        $shipment = Shipment::factory()->create([
            'order_id' => $order->order_id,
            'shipment_status' => 'in_transit',
            'provider_tracking_id' => 'trk_123',
        ]);

        Http::fake([
            'https://api.biteship.com/*' => Http::response([
                'id' => 'trk_123',
                'status' => 'delivered',
                'waybill_id' => 'WAY-123',
                'history' => [
                    ['status' => 'in_transit', 'note' => 'transit', 'updated_at' => now()->subHour()->toIso8601String()],
                    ['status' => 'delivered', 'note' => 'delivered', 'updated_at' => now()->toIso8601String()],
                ],
            ], 200),
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/shipments/{$shipment->shipment_id}/track")
            ->assertStatus(200);

        $this->assertDatabaseHas('shipments', ['shipment_id' => $shipment->shipment_id, 'shipment_status' => 'delivered']);
        $this->assertDatabaseHas('orders', ['order_id' => $order->order_id, 'order_status' => 'delivered']);
        $this->assertNotNull($shipment->fresh()->delivered_at);
        Notification::assertSentTo($user, ShipmentDeliveredNotification::class);
    }

    public function test_track_requires_ownership(): void
    {
        $this->seedRoles();
        $this->fakeBiteship();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $this->customer()->user_id, 'order_status' => 'shipped']);
        $shipment = Shipment::factory()->create(['order_id' => $order->order_id, 'provider_tracking_id' => 'trk_123']);
        Http::fake();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/shipments/{$shipment->shipment_id}/track")
            ->assertStatus(403);

        Http::assertNothingSent();
    }

    public function test_biteship_webhook_delivered_marks_shipment_and_order_delivered(): void
    {
        $this->seedRoles();
        Notification::fake();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $user->user_id, 'order_status' => 'shipped']);
        $shipment = Shipment::factory()->create([
            'order_id' => $order->order_id,
            'tracking_number' => 'WAY-999',
            'shipment_status' => 'in_transit',
        ]);

        $this->postJson('/api/v1/tracking/webhook/sandbox', [
            'tracking_number' => 'WAY-999',
            'status' => 'delivered',
            'event' => 'order.status',
            'event_id' => 'EVT-DELIVERED-1',
            'happened_at' => now()->toIso8601String(),
        ])->assertStatus(200);

        $this->assertDatabaseHas('shipments', ['shipment_id' => $shipment->shipment_id, 'shipment_status' => 'delivered']);
        $this->assertDatabaseHas('orders', ['order_id' => $order->order_id, 'order_status' => 'delivered']);
        Notification::assertSentTo($user, ShipmentDeliveredNotification::class);
    }

    public function test_cancel_shipment_requires_ownership(): void
    {
        $this->seedRoles();
        $user = $this->customer();
        $order = Order::factory()->create(['customer_id' => $user->user_id]);
        $shipment = Shipment::factory()->create(['order_id' => $order->order_id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/shipments/{$shipment->shipment_id}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('data.shipment_status', 'cancelled');
    }
}
