<?php

namespace App\Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validation rules for the product form. */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Only admins can reach these routes (see the route middleware).
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // max size in KB
        ];

        // Stock can only be set when creating a product. Inventory team changes it afterwards.
        if ($this->isMethod('POST')) {
            $rules['stock'] = ['required', 'integer', 'min:0', 'max:1000000'];
        }

        return $rules;
    }
}
