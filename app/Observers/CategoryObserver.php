<?php

namespace App\Observers;

use App\Models\Category;
use App\Services\CacheService;
use App\Support\CacheKeys;

class CategoryObserver
{
    public function __construct(private CacheService $cache)
    {
    }

    public function saved(Category $category): void
    {
        $this->cache->forget(CacheKeys::CATEGORIES_ALL);
    }

    public function deleted(Category $category): void
    {
        $this->cache->forget(CacheKeys::CATEGORIES_ALL);
    }
}
