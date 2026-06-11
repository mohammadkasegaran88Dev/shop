<?php

namespace App\Support;

class CacheKeys
{
    const CATEGORIES_ALL = 'categories.all';
    const PRODUCTS_FEATURED = 'products.featured';
    const SETTINGS = 'settings';

    public static function productIndex(array $filters): string
    {
        return 'products.index.' . md5(serialize($filters));
    }
}
