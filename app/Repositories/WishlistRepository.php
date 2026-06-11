<?php

namespace App\Repositories;

use App\Models\Wishlist;
use Illuminate\Support\Collection;

class WishlistRepository
{
    public function getUserWishlist(int $userId): Collection
    {
        return Wishlist::with('product')->where('user_id', $userId)->get();
    }

    public function find(int $userId, int $productId): ?Wishlist
    {
        return Wishlist::where('user_id', $userId)->where('product_id', $productId)->first();
    }

    public function add(int $userId, int $productId): Wishlist
    {
        return Wishlist::firstOrCreate(['user_id' => $userId, 'product_id' => $productId]);
    }

    public function remove(int $userId, int $productId): void
    {
        Wishlist::where('user_id', $userId)->where('product_id', $productId)->delete();
    }
}
