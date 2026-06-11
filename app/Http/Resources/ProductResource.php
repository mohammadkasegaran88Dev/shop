<?php
namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => $this->price,
            'compare_price' => $this->compare_price,
            'description' => $this->description,
            'sku' => $this->sku,
            'stock' => $this->stock,
            'status' => $this->status,
            'category_id' => $this->category_id,
            'images' => $this->whenLoaded('images'),
            'attributes' => $this->whenLoaded('attributes'),
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}