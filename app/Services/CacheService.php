<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CacheService
{
    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        return Cache::remember($key, $ttl, $callback);
    }

    public function forget(string $key): void
    {
        Cache::forget($key);
    }

    // public function forgetByPattern(string $pattern): void
    // {
    //     $keys = Cache::getRedis()->keys(config('cache.prefix') . ':' . $pattern);
    //     foreach ($keys as $key) {
    //         Cache::getRedis()->del($key);
    //     }
    // }

    public function forgetByPattern(string $pattern): void
    {
        $redis = Cache::getRedis();
        $prefix = config('cache.prefix') . ':';
        $cursor = 0;
        do {
            [$cursor, $keys] = $redis->scan($cursor, ['match' => $prefix . $pattern, 'count' => 100]);
            foreach ($keys as $key) {
                $redis->del($key);
            }
        } while ($cursor != 0);
    }
}
