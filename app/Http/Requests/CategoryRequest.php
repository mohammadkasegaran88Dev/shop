<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'parent_id' => $this->parent_id === 'null' ? null : $this->parent_id,
            'image' => $this->image === 'null' ? null : $this->image,
            'is_active' => filter_var($this->is_active, FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('category')?->id;

        return [
            'name' => 'required|string|max:255',
            'slug' => ['required', 'string', Rule::unique('categories', 'slug')->ignore($id)],
            'parent_id' => 'nullable|integer|exists:categories,id',
            'image' => 'nullable|string',
            'is_active' => 'boolean',
        ];
    }
}
