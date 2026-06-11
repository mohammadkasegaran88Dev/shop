<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;

class OrderController extends BaseApiController
{
    public function __construct(private OrderService $orderService)
    {
    }

    public function index()
    {
        $orders = $this->orderService->getAllOrders();
        return OrderResource::collection($orders);
    }

    public function show(Order $order)
    {
        return new OrderResource($order->load(['items.product', 'address', 'user']));
    }

    public function updateStatus(Order $order, UpdateOrderStatusRequest $request)
    {
        $order = $this->orderService->changeStatus($order, $request->validated('status'));
        return new OrderResource($order);
    }

    public function cancel(Order $order)
    {
        $order = $this->orderService->cancelOrder($order, true);
        return new OrderResource($order);
    }
}
