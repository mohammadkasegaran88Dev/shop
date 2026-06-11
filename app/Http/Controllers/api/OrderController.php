<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends BaseApiController
{
    public function __construct(private OrderService $orderService)
    {
    }

    public function index(Request $request)
    {
        $orders = $this->orderService->getUserOrders($request->user()->id);
        return OrderResource::collection($orders);
    }

    public function show(Order $order, Request $request)
    {
        $this->authorize('view', $order);
        return new OrderResource($order->load(['items.product', 'address']));
    }

    public function store(OrderRequest $request)
    {
        try {
            $order = $this->orderService->placeOrder(
                $request->user()->id,
                $request->validated('address_id'),
                $request->validated('items'),
                $request->validated('shipping_amount', 0),
                $request->validated('discount_amount', 0)
            );

            return (new OrderResource($order))->response()->setStatusCode(201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function cancel(Order $order, Request $request)
    {
        $this->authorize('cancel', $order);

        try {
            $order = $this->orderService->cancelOrder($order, false);
            return new OrderResource($order);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
