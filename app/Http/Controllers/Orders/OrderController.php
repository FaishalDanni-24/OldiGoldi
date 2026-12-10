<?php

namespace App\Http\Controllers\Orders;

use App\Exceptions\ExternalServiceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\CancelOrderRequest;
use App\Http\Requests\Orders\CheckoutRequest;
use App\Http\Requests\Orders\UpdateOrderStatusRequest;
use App\Http\Resources\Orders\OrderResource;
use App\Models\Orders\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        protected CheckoutService $checkout,
        protected OrderStatusService $statusService,
        protected CartService $cartService,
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
            ->when($request->filled('status'), fn ($query) => $query->where('order_status', $request->string('status')))
            ->when($request->filled('order_status'), fn ($query) => $query->where('order_status', $request->string('order_status')))
            ->when($request->filled('payment_status'), fn ($query) => $query->whereHas('payment', fn ($payment) => $payment->where('payment_status', $request->string('payment_status'))))
            ->when($request->filled('shipment_status'), fn ($query) => $query->whereHas('shipments', fn ($shipment) => $shipment->where('shipment_status', $request->string('shipment_status'))))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search').'%';
                $query->where(function ($query) use ($search) {
                    $query->where('order_number', 'like', $search)
                        ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $search)->orWhere('email', 'like', $search))
                        ->orWhereHas('items', fn ($item) => $item->where('product_name_snapshot', 'like', $search)->orWhere('sku_snapshot', 'like', $search));
                });
            })
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 15));

        return response()->json(['data' => OrderResource::collection($orders)]);
    }

    public function adminStats(): JsonResponse
    {
        $revenueStatuses = [
            Order::STATUS_PAID,
            Order::STATUS_PROCESSING,
            Order::STATUS_SHIPPED,
            Order::STATUS_DELIVERED,
            Order::STATUS_COMPLETED,
        ];

        return response()->json(['data' => [
            'total_orders' => Order::query()->count(),
            'pending_payment' => Order::query()->where('order_status', Order::STATUS_PENDING_PAYMENT)->count(),
            'processing' => Order::query()->whereIn('order_status', [Order::STATUS_PAID, Order::STATUS_PROCESSING])->count(),
            'delivered' => Order::query()->whereIn('order_status', [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED])->count(),
            'revenue' => Order::query()->whereIn('order_status', $revenueStatuses)->sum('total_amount'),
        ]]);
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
        $cart = $this->cartService->getOrCreateCart($user);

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

        return response()->json([
            'data' => new OrderResource($order),
            'warnings' => $order->checkout_warnings ?? [],
        ], 201);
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
