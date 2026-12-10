<?php

namespace App\Services;

use App\Events\ShipmentDelivered;
use App\Exceptions\ExternalServiceException;
use App\Models\Orders\Order;
use App\Models\Shipments\Shipment;
use App\Models\Shipments\ShipmentTrackingEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Biteship tracking / shipment client.
 *
 * Docs: https://biteship.com/en/docs (api/orders, api/trackings, api/webhook)
 */
class TrackingService
{
    protected function config(): array
    {
        return config('services.tracking', []);
    }

    protected function baseUrl(): string
    {
        return rtrim($this->config()['base_url'] ?? $this->config()['url'] ?? 'https://api.biteship.com', '/');
    }

    protected function apiKey(): ?string
    {
        return $this->config()['api_key'] ?? $this->config()['key'] ?? null;
    }

    protected function caBundle(): ?string
    {
        $bundle = $this->config()['ca_bundle'] ?? null;
        if ($bundle && file_exists($bundle)) {
            return $bundle;
        }

        return null;
    }

    public function createLabel(Shipment $shipment, array $options = []): bool
    {
        $cfg = $this->config();
        $apiKey = $this->apiKey();
        $baseUrl = $this->baseUrl();

        $shipment->loadMissing('order.items.product', 'order');

        $order = $shipment->order;

        // Origin (shipper/warehouse) from config, with sandbox fallbacks.
        $originName = $cfg['origin']['contact_name'] ?: 'OldiGoldi Test';
        $originPhone = $cfg['origin']['contact_phone'] ?: '08123456789';
        $originEmail = $cfg['origin']['contact_email'] ?: 'test@oldigoldi.test';
        $originOrg = $cfg['origin']['organization'] ?: 'OldiGoldi';
        $originAddress = $cfg['origin']['address'] ?: 'Jl. Test No. 1, Jakarta';
        $originPostal = $cfg['origin']['postal_code'] ?? null;
        $originLat = $cfg['origin']['latitude'] ?: '-6.200000';
        $originLng = $cfg['origin']['longitude'] ?: '106.816666';

        // Destination from order.
        $destName = $order?->recipient_name;
        $destPhone = $order?->recipient_phone;
        $destAddress = $order?->shipping_address_line;
        $destPostal = $order?->shipping_postal_code;
        $destCity = $order?->shipping_city;

        // Items.
        $items = [];
        foreach ($order?->items ?? [] as $item) {
            $product = $item->product;
            $items[] = [
                'name' => $item->product_name_snapshot,
                'description' => $product?->product_description,
                'category' => 'others',
                'value' => (int) round((float) $item->unit_price),
                'quantity' => (int) $item->quantity,
                'weight' => (int) ($product?->weight ?? $cfg['default_weight'] ?? 200),
                'length' => (int) ($product?->length ?? $cfg['default_length'] ?? 10),
                'width' => (int) ($product?->width ?? $cfg['default_width'] ?? 10),
                'height' => (int) ($product?->height ?? $cfg['default_height'] ?? 10),
            ];
        }

        $body = [
            'shipper_contact_name' => $originName,
            'shipper_contact_phone' => $originPhone,
            'shipper_contact_email' => $originEmail,
            'shipper_organization' => $originOrg,
            'origin_contact_name' => $originName,
            'origin_contact_phone' => $originPhone,
            'origin_contact_email' => $originEmail,
            'origin_address' => $originAddress,
            'origin_postal_code' => $originPostal,
            'destination_contact_name' => $destName,
            'destination_contact_phone' => $destPhone,
            'destination_address' => $destAddress,
            'destination_postal_code' => $destPostal,
            'courier_company' => $shipment->courier_code ?: null,
            'courier_type' => $options['courier_type'] ?? ($shipment->courier_code ? 'reg' : null),
            'courier_insurance' => $options['courier_insurance'] ?? null,
            'delivery_type' => $options['delivery_type'] ?? 'now',
            'delivery_date' => $options['delivery_date'] ?? null,
            'delivery_time' => $options['delivery_time'] ?? null,
            'order_note' => $options['order_note'] ?? $order?->customer_note,
            'reference_id' => (string) $order?->order_number,
            'items' => $items,
        ];

        // Add coordinates if configured.
        if ($originLat && $originLng) {
            $body['origin_coordinate'] = ['latitude' => (float) $originLat, 'longitude' => (float) $originLng];
        }

        // Remove null values to keep payload clean.
        $body = array_filter($body, fn ($v) => $v !== null && $v !== []);

        if ($apiKey) {
            $originPostalCode = trim((string) $originPostal);
            $hasOriginCoordinate = $originLat && $originLng;

            if (preg_match('/^\d{5}$/', $originPostalCode)) {
                $body['origin_postal_code'] = (int) $originPostalCode;
            } elseif ($hasOriginCoordinate) {
                unset($body['origin_postal_code']);
            } else {
                throw ValidationException::withMessages([
                    'origin_postal_code' => ['A valid 5-digit origin postal code or origin coordinate is required.'],
                ]);
            }

            $body['destination_postal_code'] = $this->postalCode($destPostal, 'shipping_postal_code');

            try {
                $http = Http::withHeaders([
                    'Authorization' => $apiKey,
                    'Content-Type' => 'application/json',
                ])->timeout(20);
                if ($this->caBundle()) {
                    $http = $http->withOptions(['verify' => $this->caBundle()]);
                }
                $response = $http->post($baseUrl.'/v1/orders', $body);

                if ($response->successful()) {
                    $data = $response->json();
                    $shipment->provider_shipment_id = $data['id'] ?? $shipment->provider_shipment_id;
                    $shipment->provider_tracking_id = $data['courier']['tracking_id'] ?? $shipment->provider_tracking_id;
                    $shipment->tracking_number = $data['courier']['waybill_id'] ?? $shipment->tracking_number;
                    $shipment->courier_code = $data['courier']['company'] ?? $shipment->courier_code;
                    $shipment->courier_name = ! empty($data['courier']['name'])
                        ? $data['courier']['name']
                        : ($data['courier']['company'] ?? $shipment->courier_name);
                    $shipment->shipment_status = Shipment::mapBiteshipStatus($data['status'] ?? 'confirmed');
                    $shipment->shipped_at = $shipment->shipped_at ?? now();
                    if ($shipment->shipment_status === Shipment::STATUS_DELIVERED) {
                        $shipment->delivered_at = $shipment->delivered_at ?? now();
                    }
                    $shipment->last_synced_at = now();
                    $shipment->save();

                    return true;
                }

                Log::warning('Biteship createOrder failed', ['status' => $response->status(), 'body' => $response->body()]);

                if ((string) ($response->json('code') ?? '') === '40002020' || (int) ($response->json('code') ?? 0) === 40002020) {
                    throw ValidationException::withMessages([
                        'postal_code' => ['Biteship reports invalid or missing postal code. Check order shipping + Biteship origin postal + address match.'],
                    ]);
                }

                throw new ExternalServiceException(
                    'Biteship',
                    $response->status(),
                    'Biteship createOrder failed: HTTP '.$response->status()
                );
            } catch (\Throwable $e) {
                Log::error('Biteship createOrder exception', ['error' => $e->getMessage()]);
                if ($e instanceof ValidationException) {
                    throw $e;
                }
                if (! $e instanceof ExternalServiceException) {
                    throw new ExternalServiceException('Biteship', null, $e->getMessage(), $e);
                }
                throw $e;
            }
        }

        // Sandbox fallback: mark label created locally.
        $shipment->shipment_status = Shipment::STATUS_LABEL_CREATED;
        $shipment->shipped_at = $shipment->shipped_at ?? now();
        $shipment->save();

        return true;
    }

    private function postalCode(mixed $value, string $field): int
    {
        $postalCode = trim((string) $value);

        if (! preg_match('/^\d{5}$/', $postalCode)) {
            throw ValidationException::withMessages([
                $field => ['A valid 5-digit postal code is required.'],
            ]);
        }

        return (int) $postalCode;
    }

    public function syncTracking(Shipment $shipment): int
    {
        $cfg = $this->config();
        $apiKey = $this->apiKey();
        $baseUrl = $this->baseUrl();
        $added = 0;

        $deliveredNow = false;

        $trackingId = $shipment->provider_tracking_id;
        if ($apiKey && $trackingId) {
            try {
                $http = Http::withHeaders([
                    'Authorization' => $apiKey,
                ])->timeout(15);
                if ($this->caBundle()) {
                    $http = $http->withOptions(['verify' => $this->caBundle()]);
                }
                $response = $http->get($baseUrl.'/v1/trackings/'.$trackingId);

                if ($response->successful()) {
                    $data = $response->json();
                    $history = $data['history'] ?? [];
                    foreach ($history as $ev) {
                        $status = Shipment::mapBiteshipStatus($ev['status'] ?? 'unknown');
                        $happenedAt = isset($ev['updated_at'])
                            ? Carbon::parse($ev['updated_at'])->utc()
                            : now();
                        // Dedup by (shipment_id, happened_at, status).
                        $exists = $shipment->trackingEvents()
                            ->where('happened_at', $happenedAt)
                            ->where('event_status', $status)
                            ->exists();
                        if ($exists) {
                            continue;
                        }
                        ShipmentTrackingEvent::create([
                            'shipment_id' => $shipment->shipment_id,
                            // Per-event id (not the shared tracking id) to respect UNIQUE(shipment_id, external_event_id).
                            'external_event_id' => $ev['event_id'] ?? $ev['id'] ?? null,
                            'event_code' => $ev['status'] ?? null,
                            'event_status' => $status,
                            'description' => $ev['note'] ?? null,
                            'location' => null,
                            'happened_at' => $happenedAt,
                            'raw_payload' => $ev,
                        ]);
                        $added++;
                    }

                    $topStatus = Shipment::mapBiteshipStatus($data['status'] ?? $shipment->shipment_status);
                    if ($topStatus && $topStatus !== $shipment->shipment_status) {
                        $shipment->shipment_status = $topStatus;
                        if ($topStatus === Shipment::STATUS_DELIVERED) {
                            $shipment->delivered_at = $shipment->delivered_at ?? now();
                            $deliveredNow = true;
                        }
                    }
                    $shipment->tracking_number = $data['waybill_id'] ?? $shipment->tracking_number;
                }
            } catch (\Throwable $e) {
                Log::error('Biteship syncTracking exception', ['error' => $e->getMessage()]);
            }
        }

        $shipment->last_synced_at = now();
        $shipment->save();

        if ($deliveredNow) {
            $this->notifyDelivered($shipment->fresh());
        }

        return $added;
    }

    protected function notifyDelivered(Shipment $shipment): void
    {
        event(new ShipmentDelivered($shipment));

        $order = $shipment->order;
        if ($order && $order->order_status !== Order::STATUS_DELIVERED) {
            app(OrderStatusService::class)->transition($order, Order::STATUS_DELIVERED, null);
        }
    }

    public function verifyWebhook(array $payload, ?string $signature = null, ?string $headerName = null): bool
    {
        // Biteship uses a static secret in a custom header; verification is handled in middleware.
        // This method retained for controller compatibility.
        return true;
    }

    /**
     * Parse a Biteship webhook payload and update the shipment.
     * Returns true if a shipment was found & updated.
     */
    public function handleWebhook(array $payload, ?string $deliveryId = null): bool
    {
        $event = $payload['event'] ?? null;
        $biteshipOrderId = $payload['order_id'] ?? null;

        $shipment = null;
        if ($biteshipOrderId) {
            $shipment = Shipment::where('provider_shipment_id', $biteshipOrderId)->first();
        }
        if (! $shipment && ! empty($payload['courier_tracking_id'])) {
            $shipment = Shipment::where('provider_tracking_id', $payload['courier_tracking_id'])->first();
        }
        if (! $shipment && ! empty($payload['tracking_number'])) {
            $shipment = Shipment::where('tracking_number', $payload['tracking_number'])->first();
        }

        if (! $shipment) {
            return false;
        }

        // Dedup via delivery id or payload event id.
        $payloadEventId = $payload['external_event_id'] ?? $payload['event_id'] ?? null;
        if ($deliveryId && $shipment->trackingEvents()->where('external_event_id', $deliveryId)->exists()) {
            return true;
        }
        if ($payloadEventId && $shipment->trackingEvents()->where('external_event_id', $payloadEventId)->exists()) {
            return true;
        }

        $status = $payload['status'] ?? $payload['event_status'] ?? null;
        if (($event === 'order.status' || $event === null) && $status) {
            $newStatus = Shipment::mapBiteshipStatus($status);
            // If status not in biteship map but is our own enum value, use directly.
            if (! in_array($newStatus, [Shipment::STATUS_LABEL_CREATED, Shipment::STATUS_PICKED_UP, Shipment::STATUS_IN_TRANSIT, Shipment::STATUS_OUT_FOR_DELIVERY, Shipment::STATUS_DELIVERED, Shipment::STATUS_CANCELLED, Shipment::STATUS_RETURNED, Shipment::STATUS_FAILED, Shipment::STATUS_UNKNOWN], true)) {
                $newStatus = $status;
            }
            $shipment->shipment_status = $newStatus;
            if ($newStatus === Shipment::STATUS_DELIVERED) {
                $shipment->delivered_at = $shipment->delivered_at ?? now();
            }
            $shipment->last_synced_at = now();
            if (! empty($payload['courier_waybill_id'])) {
                $shipment->tracking_number = $payload['courier_waybill_id'];
            }
            if (! empty($payload['tracking_number'])) {
                // keep existing tracking_number if already set
            }
            $shipment->save();

            $eventTimestamp = $payload['happened_at'] ?? $payload['updated_at'] ?? null;
            $happenedAt = $eventTimestamp !== null
                ? Carbon::parse($eventTimestamp)->utc()
                : now();

            ShipmentTrackingEvent::create([
                'shipment_id' => $shipment->shipment_id,
                'external_event_id' => $deliveryId ?? $payloadEventId,
                'event_code' => $payload['event_code'] ?? $status,
                'event_status' => $payload['event_status'] ?? $newStatus,
                'description' => $payload['description'] ?? null,
                'location' => $payload['location'] ?? null,
                'happened_at' => $happenedAt,
                'raw_payload' => $payload,
            ]);

            // Shipment delivered -> notify + order -> delivered.
            if ($newStatus === Shipment::STATUS_DELIVERED) {
                $this->notifyDelivered($shipment->fresh());
            }
        } elseif ($event === 'order.waybill_id') {
            if (! empty($payload['courier_waybill_id'])) {
                $shipment->tracking_number = $payload['courier_waybill_id'];
            }
            $shipment->last_synced_at = now();
            $shipment->save();
        } elseif ($event === 'order.price') {
            // Optional: adjust order/payment amount. Skipped for now.
            $shipment->last_synced_at = now();
            $shipment->save();
        }

        return true;
    }
}
