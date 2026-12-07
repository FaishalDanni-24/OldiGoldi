<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Http\Resources\Orders\OrderStatusHistoryResource;
use App\Models\Orders\Order;
use Illuminate\Http\JsonResponse;

class OrderStatusHistoryController extends Controller
{
    public function index(Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        return response()->json(['data' => OrderStatusHistoryResource::collection($order->statusHistories()->orderBy('changed_at')->get())]);
    }
}
