<?php

namespace App\Repositories;

use App\Models\Order;

class OrderRepository
{
    public function allForUser(int $userId)
    {
        return Order::with(['items.product', 'address'])
            ->where('user_id', $userId)
            ->latest()
            ->paginate(15);
    }

    public function allForAdmin()
    {
        return Order::with(['items.product', 'user', 'address'])
            ->latest()
            ->paginate(15);
    }

    public function findById(int $id): Order
    {
        return Order::with(['items.product', 'address'])->findOrFail($id);
    }

    public function create(array $data): Order
    {
        return Order::create($data);
    }

    public function updateStatus(Order $order, string $status): Order
    {
        $order->update(['status' => $status]);
        return $order->fresh();
    }

    public function updatePaymentStatus(Order $order, string $paymentStatus): Order
    {
        $order->update(['payment_status' => $paymentStatus]);
        return $order->fresh();
    }
    // public function createItems(Order $order, array $items): void
    // {
    //     $order->items()->createMany($items);
    // }
}
