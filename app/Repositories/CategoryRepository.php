<?php
namespace App\Repositories;
use App\Models\Category;
use App\Models\Product;
use App\Services\CacheService;
use App\Support\CacheKeys;

class CategoryRepository
{
    public function __construct(private CacheService $cache)
    {
    }
    public function all(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->cache->remember(CacheKeys::CATEGORIES_ALL, 3600, function () {
            return Category::withCount('products')->orderBy('sort_order')->get();
        });
    }
    // public function all()
    // {
    //     return Category::with('children')->whereNull('parent_id')->get();
    // }
    public function findOrFail(int $id)
    {
        return Category::with('children')->findOrFail($id);
    }
    public function create(array $data)
    {
        return Category::create($data);
    }
    public function update(int $id, array $data): Category
    {
        $category = Category::findOrFail($id);
        $category->update($data);
        return $category->fresh();
    }
    public function delete(int $id)
    {
        return Category::findOrFail($id)->delete();
    }
}