<?php

namespace App\Repositories;

use App\Models\Cart;
use App\Models\CartItem;

class CartRepository
{
    /**
     * سبد خریدی کاربر را پیدا کن
     */
    public function findByUser(int $userId): ?Cart
    {
        return Cart::with('items.product')->where('user_id', $userId)->first();
    }

    /**
     * سبد جدید ایجاد کن
     */
    public function create(array $data): Cart
    {
        return Cart::create($data);
    }

    /**
     * محصول در سبد را پیدا کن
     */
    public function findItem(int $cartId, int $productId): ?CartItem
    {
        return CartItem::where('cart_id', $cartId)->where('product_id', $productId)->first();
    }

    /**
     * محصول را به سبد اضافه کن یا تعداد را افزایش بده
     */
    public function addItem(int $cartId, int $productId, int $quantity): CartItem
    {
        $item = $this->findItem($cartId, $productId);

        if ($item) {
            $item->increment('quantity', $quantity);
            return $item->fresh();
        }

        return CartItem::create([
            'cart_id' => $cartId,
            'product_id' => $productId,
            'quantity' => $quantity,
        ]);
    }

    /**
     * تعداد محصول را بروزرسانی کن
     */
    public function updateItem(CartItem $item, int $quantity): CartItem
    {
        $item->update(['quantity' => $quantity]);
        return $item;
    }

    /**
     * محصول را از سبد حذف کن
     */
    public function removeItem(CartItem $item): void
    {
        $item->delete();
    }

    /**
     * کل سبد را پاک کن
     */
    public function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
    }
}
