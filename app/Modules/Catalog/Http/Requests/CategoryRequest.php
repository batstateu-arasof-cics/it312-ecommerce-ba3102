<?php

namespace App\Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validation rules for the category form. */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Only admins can reach these routes (see the route middleware).
        return true;
    }

    public function rules(): array
    {
        $category = $this->route('category'); // null when creating a new category

        $parentRules = ['nullable', 'integer', 'exists:categories,id'];
        if ($category) {
            // a category cannot be its own parent, or sit under one of its own sub-categories
            $parentRules[] = Rule::notIn(array_merge([$category->id], $category->descendantIds()));
        }

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category?->id)],
            'parent_id' => $parentRules,
        ];
    }

    public function messages(): array
    {
        return [
            'parent_id.not_in' => 'A category cannot be its own parent or sit inside its own sub-categories.',
        ];
    }
}
