<?php
namespace App\Repositories;
use App\Models\Product;
use App\Services\CacheService;
use App\Support\CacheKeys;

class ProductRepository
{
    public function __construct(private CacheService $cache)
    {
    }

    public function all(array $filters = [])
    {
        return Product::query()
            ->when($filters['category_id'] ?? null, fn($q, $v) => $q->where('category_id', $v))
            ->when($filters['search'] ?? null, fn($q, $v) => $q->where('name', 'like', "%$v%"))
            ->paginate($filters['per_page'] ?? 15);
    }
    public function find(int $id): Product
    {
        return Product::findOrFail($id);
    }


    public function search(array $filters): \Illuminate\Pagination\LengthAwarePaginator
    {
        $key = CacheKeys::productIndex($filters);

        return $this->cache->remember($key, 300, function () use ($filters) {
            $query = Product::query()->with(['category', 'images']);

            if (!empty($filters['q'])) {
                $query->where('name', 'like', "%{$filters['q']}%");
            }
            if (!empty($filters['category_id'])) {
                $query->where('category_id', $filters['category_id']);
            }
            if (!empty($filters['min_price'])) {
                $query->where('price', '>=', $filters['min_price']);
            }
            if (!empty($filters['max_price'])) {
                $query->where('price', '<=', $filters['max_price']);
            }
            if (!empty($filters['in_stock'])) {
                $query->where('stock', '>', 0);
            }

            return $query->paginate(20);
        });
    }

    public function getFeatured(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->cache->remember(CacheKeys::PRODUCTS_FEATURED, 1800, function () {
            return Product::where('is_featured', true)->with('images')->get();
        });
    }

    public function create(array $data): Product
    {
        return Product::create($data);
    }

    public function update(Product $product, array $data): Product
    {
        $product->update($data);
        return $product;
    }
    public function delete(Product $product): void
    {
        $product->delete();
    }
}