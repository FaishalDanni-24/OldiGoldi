<?php

namespace App\Http\Controllers\Shipments;

use App\Exceptions\ExternalServiceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shipments\CreateShipmentRequest;
use App\Http\Resources\Shipments\ShipmentResource;
use App\Models\Orders\Order;
use App\Models\Shipments\Shipment;
use App\Services\OrderStatusService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ShipmentController extends Controller
{
    public function __construct(
        protected TrackingService $tracking,
        protected OrderStatusService $statusService,
    ) {}

    public function show(Shipment $shipment): JsonResponse
    {
        $user = request()->user();
        if (! $user || ($shipment->order->customer_id !== $user->user_id && ! $user->isAdmin())) {
            abort(403);
        }

        return response()->json(['data' => new ShipmentResource($shipment->load('trackingEvents', 'order'))]);
    }

    public function store(CreateShipmentRequest $request, Order $order): JsonResponse
    {
        $user = $request->user();

        // Route-model order is authoritative; any body order_id is ignored.
        if ((int) $order->customer_id !== (int) $user->user_id && ! $user->isAdmin()) {
            abort(403);
        }

        // Order-state guard: only paid / processing orders can ship.
        if (! in_array($order->order_status, [Order::STATUS_PAID, Order::STATUS_PROCESSING], true)) {
            return response()->json(['message' => 'Order cannot be shipped in current status.'], 422);
        }

        $validated = $request->validated();

        try {
            $shipment = DB::transaction(function () use ($order, $validated, $user) {
                $shipment = Shipment::create([
                    'order_id' => $order->order_id,
                    'tracking_provider' => 'biteship',
                    'courier_code' => $validated['courier_company'],
                    'courier_name' => null,
                    'tracking_number' => null,
                    'shipment_status' => Shipment::STATUS_PENDING,
                ]);

                $this->tracking->createLabel($shipment, [
                    'courier_type' => $validated['courier_type'],
                    'delivery_type' => $validated['delivery_type'] ?? 'now',
                    'delivery_date' => $validated['delivery_date'] ?? null,
                    'delivery_time' => $validated['delivery_time'] ?? null,
                    'courier_insurance' => $validated['courier_insurance'] ?? null,
                    'order_note' => $validated['order_note'] ?? null,
                ]);

                // Order -> shipped.
                $this->statusService->transition($order, Order::STATUS_SHIPPED, $user);

                return $shipment->fresh('trackingEvents');
            });
        } catch (ExternalServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json(['data' => new ShipmentResource($shipment)], 201);
    }

    public function track(Shipment $shipment): JsonResponse
    {
        $this->authorizeShipment($shipment);

        $added = $this->tracking->syncTracking($shipment);

        $fresh = $shipment->fresh();

        return response()->json([
            'data' => new ShipmentResource($fresh->fresh('trackingEvents')),
            'new_events' => $added,
        ]);
    }

    public function cancel(Shipment $shipment): JsonResponse
    {
        $this->authorizeShipment($shipment);

        $shipment->shipment_status = Shipment::STATUS_CANCELLED;
        $shipment->save();

        return response()->json(['data' => new ShipmentResource($shipment->fresh())]);
    }

    protected function authorizeShipment(Shipment $shipment): void
    {
        $user = request()->user();

        if (! $user || ((int) $shipment->order->customer_id !== (int) $user->user_id && ! $user->isAdmin())) {
            abort(403);
        }
    }
}
