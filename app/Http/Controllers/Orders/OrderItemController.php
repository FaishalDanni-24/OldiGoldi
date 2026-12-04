<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Http\Resources\Orders\OrderItemResource;
use App\Models\Orders\Order;
use Illuminate\Http\JsonResponse;

class OrderItemController extends Controller
{
    public function index(Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        return response()->json(['data' => OrderItemResource::collection($order->items)]);
    }
}
