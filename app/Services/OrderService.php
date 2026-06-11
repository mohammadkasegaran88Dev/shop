<?php

namespace App\Services;

use App\Events\OrderPlaced;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private OrderRepository $orderRepository,
        private ProductRepository $productRepository
    ) {
    }

    public function getUserOrders(int $userId)
    {
        return $this->orderRepository->allForUser($userId);
    }

    public function getAllOrders()
    {
        return $this->orderRepository->allForAdmin();
    }

    public function getOrder(int $orderId): Order
    {
        return $this->orderRepository->findById($orderId);
    }

    public function placeOrder(
        int $userId,
        int $addressId,
        array $items,
        int $shippingAmount = 0,
        int $discountAmount = 0
    ): Order {
        $totalAmount = 0;
        $orderItems = [];

        foreach ($items as $item) {
            $product = $this->productRepository->findById($item['product_id']);

            if ($product->stock < $item['quantity']) {
                throw new \Exception("موجودی کافی برای محصول {$product->name} موجود نیست.");
            }

            $unitPrice = $product->price;
            $orderItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $item['quantity'],
                'unit_price' => $unitPrice,
            ];

            $totalAmount += $unitPrice * $item['quantity'];
        }

        $totalAmount += $shippingAmount - $discountAmount;

        $order = DB::transaction(function () use ($userId, $addressId, $totalAmount, $shippingAmount, $discountAmount, $orderItems) {
            $order = $this->orderRepository->create([
                'user_id' => $userId,
                'address_id' => $addressId,
                'total_amount' => $totalAmount,
                'shipping_amount' => $shippingAmount,
                'discount_amount' => $discountAmount,
                'tracking_code' => $this->generateTrackingCode(),
            ]);

            $order->items()->createMany($orderItems);

            foreach ($orderItems as $item) {
                $this->productRepository->decrementStock($item['product_id'], $item['quantity']);
            }

            return $order;
        });

        OrderPlaced::dispatch($order);

        return $order->load(['items.product', 'address']);
    }

    public function changeStatus(Order $order, string $newStatus): Order
    {
        $oldStatus = $order->status;

        if ($oldStatus === $newStatus) {
            return $order;
        }

        $updated = $this->orderRepository->updateStatus($order, $newStatus);
        OrderStatusChanged::dispatch($updated, $oldStatus, $newStatus);

        return $updated;
    }

    public function changePaymentStatus(Order $order, string $paymentStatus): Order
    {
        return $this->orderRepository->updatePaymentStatus($order, $paymentStatus);
    }

    public function cancelOrder(Order $order, bool $isAdmin = false): Order
    {
        if (!$isAdmin && !in_array($order->status, ['pending', 'paid'])) {
            throw new \Exception('فقط سفارش‌های در انتظار یا پرداخت شده قابل لغو هستند.');
        }

        return $this->changeStatus($order, 'cancelled');
    }

    private function generateTrackingCode(): string
    {
        return 'ORD-' . strtoupper(uniqid());
    }
}
