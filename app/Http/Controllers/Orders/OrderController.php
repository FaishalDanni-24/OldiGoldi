<?php

namespace App\Http\Controllers\Orders;

use App\Exceptions\ExternalServiceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\CancelOrderRequest;
use App\Http\Requests\Orders\CheckoutRequest;
use App\Http\Requests\Orders\UpdateOrderStatusRequest;
use App\Http\Resources\Orders\OrderResource;
use App\Models\Orders\Order;
use App\Services\CheckoutService;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        protected CheckoutService $checkout,
        protected OrderStatusService $statusService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->where('customer_id', $request->user()->user_id)
            ->with(['items', 'payment', 'shipments'])
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 15));

        return response()->json(['data' => OrderResource::collection($orders)]);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->with(['items', 'payment', 'shipments', 'customer.role'])
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 15));

        return response()->json(['data' => OrderResource::collection($orders)]);
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        return response()->json(['data' => new OrderResource($order->load(['items', 'payment', 'shipments.trackingEvents', 'statusHistories']))]);
    }

    public function store(CheckoutRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $cart = $user->cart;

        if (! $cart || $cart->items()->count() === 0) {
            return response()->json(['message' => 'Cart is empty.'], 422);
        }

        $snapshot = array_intersect_key($validated, array_flip([
            'recipient_name', 'recipient_phone',
            'shipping_address_line', 'shipping_district', 'shipping_city',
            'shipping_province', 'shipping_postal_code',
        ]));

        try {
            $order = $this->checkout->checkout($cart, $validated['address_id'], $snapshot, $validated['customer_note'] ?? null);
        } catch (ExternalServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json(['data' => new OrderResource($order)], 201);
    }

    public function cancel(CancelOrderRequest $request, Order $order): JsonResponse
    {
        $this->authorize('cancel', $order);

        if (! in_array($order->order_status, [Order::STATUS_PENDING_PAYMENT, Order::STATUS_PAID], true)) {
            return response()->json(['message' => 'Order cannot be cancelled in current status.'], 422);
        }

        $order = $this->statusService->transition($order, Order::STATUS_CANCELLED, $request->user(), $request->input('note'));

        return response()->json(['data' => new OrderResource($order)]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $this->authorize('update', $order);
        $validated = $request->validated();
        $order = $this->statusService->transition($order, $validated['status'], $request->user(), $validated['note'] ?? null);

        return response()->json(['data' => new OrderResource($order)]);
    }
}
