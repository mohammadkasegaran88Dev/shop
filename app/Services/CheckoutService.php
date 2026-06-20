<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Repositories\CartRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use Exception;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(
        private CartRepository $cartRepo,
        private OrderRepository $orderRepo,
        private ProductRepository $productRepo,
    ) {
    }

    /**
     * ایجاد سفارش از سبد خریدی - تمام عملیات در یک Transaction
     * 
     * @param Cart $cart
     * @param array $checkoutData شامل آدرس، روش پرداخت و...
     * @return Order
     * @throws Exception
     */
    public function checkout(Cart $cart, array $checkoutData): Order
    {
        return DB::transaction(function () use ($cart, $checkoutData) {
            // بارگذاری آیتم‌های سبد
            $cart->load('items.product');

            // اگر سبد خالی است
            if ($cart->items->isEmpty()) {
                throw new Exception('سبد خریدتان خالی است');
            }

            // تعقق از موجودی محصولات
            foreach ($cart->items as $item) {
                $this->validateStock($item->product, $item->quantity);
            }

            // ایجاد سفارش
            $order = $this->createOrder($cart, $checkoutData);

            // کم کردن موجودی محصولات
            foreach ($cart->items as $item) {
                $this->decrementProductStock($item->product, $item->quantity);
            }

            // پاک کردن سبد
            $this->cartRepo->clearCart($cart);

            return $order;
        });
    }

    /**
     * تعقق موجودی محصول
     */
    private function validateStock(Product $product, int $quantity): void
    {
        // اگر محصول سهام محدودی دارد
        if ($product->track_quantity && $product->stock < $quantity) {
            throw new Exception(
                "محصول '{$product->name}' تنها {$product->stock} عدد موجود است"
            );
        }
    }

    /**
     * ایجاد سفارش - تمام عملیات در یک Transaction
     */
    private function createOrder(Cart $cart, array $checkoutData): Order
    {
        $orderData = [
            'user_id' => $cart->user_id,
            'status' => 'pending',
            'total_amount' => 0,
            ...$checkoutData,
        ];

        $order = Order::create($orderData);
        $totalAmount = 0;

        // ایجاد آیتم‌های سفارش
        foreach ($cart->items as $cartItem) {
            $subtotal = $cartItem->product->price * $cartItem->quantity;
            $totalAmount += $subtotal;

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $cartItem->product_id,
                'quantity' => $cartItem->quantity,
                'price' => $cartItem->product->price,
                'subtotal' => $subtotal,
            ]);
        }

        // به‌روزرسانی مبلغ کل سفارش
        $order->update(['total_amount' => $totalAmount]);

        return $order;
    }

    /**
     * کم کردن موجودی محصول
     */
    private function decrementProductStock(Product $product, int $quantity): void
    {
        if ($product->track_quantity) {
            // استفاده از update برای اجتناب از Race Condition
            $result = Product::where('id', $product->id)
                ->where('stock', '>=', $quantity)
                ->decrement('stock', $quantity);

            // اگر کم نشد یعنی موجودی کافی نبود
            if (!$result) {
                throw new Exception("موجودی محصول '{$product->name}' کافی نیست");
            }
        }
    }

    /**
     * لغو سفارش و برگردان موجودی
     */
    public function cancelOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            // فقط سفارش‌های pending را می‌توان لغو کرد
            if ($order->status !== 'pending') {
                throw new Exception("فقط سفارش‌های انتظار آپ قابل لغو هستند");
            }

            $order->load('items');

            // برگردان موجودی برای هر آیتم
            foreach ($order->items as $item) {
                if ($item->product->track_quantity) {
                    $item->product->increment('stock', $item->quantity);
                }
            }

            // تغییر وضعیت سفارش به cancelled
            $order->update(['status' => 'cancelled']);
        });
    }
}
