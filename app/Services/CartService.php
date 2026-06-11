<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Repositories\CartRepository;
use Illuminate\Http\Request;

class CartService
{
    public function __construct(private CartRepository $repo)
    {
    }

    public function getOrCreateCart(Request $request): Cart
    {
        if ($request->user()) {
            return $this->repo->findByUser($request->user()->id)
                ?? $this->repo->create(['user_id' => $request->user()->id]);
        }

        $sessionId = $request->session()->getId();
        return $this->repo->findBySession($sessionId)
            ?? $this->repo->create(['session_id' => $sessionId]);
    }

    public function addItem(Cart $cart, int $productId, int $quantity): CartItem
    {
        return $this->repo->addItem($cart->id, $productId, $quantity);
    }

    public function updateItem(CartItem $item, int $quantity): CartItem
    {
        return $this->repo->updateItem($item, $quantity);
    }

    public function removeItem(CartItem $item): void
    {
        $this->repo->removeItem($item);
    }

    public function clearCart(Cart $cart): void
    {
        $this->repo->clearCart($cart);
    }

    public function mergeOnLogin(string $sessionId, int $userId): void
    {
        $this->repo->mergeGuestCart($sessionId, $userId);
    }
}
