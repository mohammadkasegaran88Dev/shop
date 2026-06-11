<?php

namespace App\Repositories;

use App\Models\Cart;
use App\Models\CartItem;

class CartRepository
{
    public function findByUser(int $userId): ?Cart
    {
        return Cart::with('items.product')->where('user_id', $userId)->first();
    }

    public function findBySession(string $sessionId): ?Cart
    {
        return Cart::with('items.product')->where('session_id', $sessionId)->first();
    }

    public function create(array $data): Cart
    {
        return Cart::create($data);
    }

    public function findItem(int $cartId, int $productId): ?CartItem
    {
        return CartItem::where('cart_id', $cartId)->where('product_id', $productId)->first();
    }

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

    public function updateItem(CartItem $item, int $quantity): CartItem
    {
        $item->update(['quantity' => $quantity]);
        return $item;
    }

    public function removeItem(CartItem $item): void
    {
        $item->delete();
    }

    public function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
    }

    public function mergeGuestCart(string $sessionId, int $userId): void
    {
        $guest = Cart::where('session_id', $sessionId)->with('items')->first();
        if (!$guest)
            return;

        $userCart = $this->findByUser($userId) ?? $this->create(['user_id' => $userId]);

        foreach ($guest->items as $item) {
            $this->addItem($userCart->id, $item->product_id, $item->quantity);
        }

        $guest->delete();
    }
}
