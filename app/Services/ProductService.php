<?php
namespace App\Services;
use App\Http\Requests\ProductFilterRequest;
use App\Models\Product;
use App\Repositories\ProductRepository;
use Illuminate\Support\Facades\Storage;


class ProductService
{
    public function __construct(private ProductRepository $repo)
    {
    }

    public function list(array $filters)
    {

        return $this->repo->all($filters);
    }
    public function show(int $id): Product
    {
        return $this->repo->find($id);
    }

    public function search(ProductFilterRequest $request)
    {
        // return $this->repo->search($request);
        return $this->repo->search($request->all());
    }

    public function store(array $data): Product
    {
        $images = $data['images'] ?? [];
        $attributes = $data['attributes'] ?? [];
        unset($data['images'], $data['attributes']);
        $product = $this->repo->create($data);
        $this->syncImages($product, $images);
        $this->syncAttributes($product, $attributes);
        // if (isset($data['image'])) {
        //     $data['image'] = $data['image']->store('products', 'public');
        // }
        return $product;

    }

    public function update(int $id, array $data): Product
    {
        $product = $this->repo->find($id);
        $images = $data['images'] ?? null;
        $attributes = $data['attributes'] ?? null;
        unset($data['images'], $data['attributes']);
        $this->repo->update($product, $data);
        // if (isset($data['image'])) {
        //     Storage::disk('public')->delete($product->image);
        //     $data['image'] = $data['image']->store('products', 'public');
        // }
        if ($images !== null)
            $this->syncImages($product, $images, deleteOld: true);
        if ($attributes !== null)
            $this->syncAttributes($product, $attributes);

        return $product;
    }

    public function destroy(int $id): void
    {
        // $product = $this->repo->find($id);
        // Storage::disk('public')->delete($product->image);
        // $this->repo->delete($product);


        $product = $this->repo->find($id);
        foreach ($product->images as $img) {
            Storage::disk('public')->delete($img->path);
        }
        $this->repo->delete($product);
    }
    private function syncImages(Product $product, array $images, bool $deleteOld = false): void
    {
        if ($deleteOld) {
            foreach ($product->images as $img) {
                Storage::disk('public')->delete($img->path);
                $product->images()->delete();
            }
        }
        foreach ($images as $i => $file) {
            $product->images->create([
                'path' => $file->store('products', 'public'),
                'is_primary' => $i === 0,
                'sort_order' => $i

            ]);
        }
    }
    private function syncAttributes(Product $product, array $attributes): void
    {
        $product->attributes()->delete();
        $product->attributes()->createMany($attributes);
    }
}