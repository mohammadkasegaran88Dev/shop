<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'body' => 'required|string|max:2000',
            'rating' => 'nullable|integer|min:1|max:5',
            'parent_id' => 'nullable|exists:reviews,id',
        ];
    }
}
