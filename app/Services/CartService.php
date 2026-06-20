<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use App\Repositories\CartRepository;

class CartService
{
    public function __construct(private CartRepository $repo)
    {
    }

    /**
     * سبد خریدی کاربر را دریافت یا ایجاد کن
     */
    public function getOrCreateCart(User $user): Cart
    {
        return $this->repo->findByUser($user->id)
            ?? $this->repo->create(['user_id' => $user->id]);
    }

    /**
     * محصول را به سبد اضافه کن
     */
    public function addItem(Cart $cart, int $productId, int $quantity): CartItem
    {
        return $this->repo->addItem($cart->id, $productId, $quantity);
    }

    /**
     * تعداد محصول را تغییر دهند
     */
    public function updateItem(CartItem $item, int $quantity): CartItem
    {
        return $this->repo->updateItem($item, $quantity);
    }

    /**
     * محصول را از سبد حذف کن
     */
    public function removeItem(CartItem $item): void
    {
        $this->repo->removeItem($item);
    }

    /**
     * کل سبد را پاک کن
     */
    public function clearCart(Cart $cart): void
    {
        $this->repo->clearCart($cart);
    }
}