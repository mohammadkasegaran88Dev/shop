<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{

    public function authorize()
    {
        return true;
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->id;
        return [
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',

            'slug' => [
                'required',
                'string',
                Rule::unique('products', 'slug')->ignore($this->route('product')),
            ],
            'description' => 'nullable|string',
            'sku' => 'nullable|string|unique:products,sku,' . $productId,
            'stock' => 'integer|min:0',
            'compare_price' => 'nullable|numeric|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'status' => 'in:active,inactive,draft',
            'images' => 'nullable|array',
            'images.*' => 'image|max:2048',
            'attributes' => 'nullable|array',
            'attributes.*.key' => 'required_with:attributes|string',
            'attributes.*.value' => 'required_with:attributes|string',
        ];
    }
}