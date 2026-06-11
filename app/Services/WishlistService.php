<?php

namespace App\Services;

use App\Models\Wishlist;
use App\Repositories\WishlistRepository;
use Illuminate\Support\Collection;

class WishlistService
{
    public function __construct(private WishlistRepository $repo)
    {
    }

    public function getWishlist(int $userId): Collection
    {
        return $this->repo->getUserWishlist($userId);
    }

    public function toggle(int $userId, int $productId): array
    {
        $existing = $this->repo->find($userId, $productId);

        if ($existing) {
            $this->repo->remove($userId, $productId);
            return ['added' => false];
        }

        $this->repo->add($userId, $productId);
        return ['added' => true];
    }

    public function remove(int $userId, int $productId): void
    {
        $this->repo->remove($userId, $productId);
    }
}
