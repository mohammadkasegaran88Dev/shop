<?php
namespace App\Services;
use App\Models\Product;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use Illuminate\Support\Facades\Storage;


class CategoryService
{
    public function __construct(private CategoryRepository $repo)
    {
    }

    public function all()
    {
        return $this->repo->all();
    }
    public function find(int $id)
    {
        return $this->repo->findOrFail($id);
    }
    public function create(array $data)
    {
        return $this->repo->create($data);
    }
    public function update(int $id, array $data)
    {
        return $this->repo->update($id, $data);
    }
    public function delete(int $id)
    {
        return $this->repo->delete($id);
    }
}