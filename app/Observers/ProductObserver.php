<?php

namespace App\Observers;

use App\Models\Product;
use App\Services\CacheService;
use App\Support\CacheKeys;

class ProductObserver
{
    public function __construct(private CacheService $cache)
    {
    }

    public function saved(Product $product): void
    {
        $this->cache->forget(CacheKeys::PRODUCTS_FEATURED);
        $this->cache->forgetByPattern('products.index.*');
    }

    public function deleted(Product $product): void
    {
        $this->saved($product);
    }
}
