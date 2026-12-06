<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $category = $this->route('category');
        $categoryId = $category instanceof Category ? $category->id : null;

        // A category may not be its own parent. Cycles deeper than one
        // level are out of scope for this admin form.
        $parentRules = ['nullable', 'integer', 'exists:categories,id'];

        if ($categoryId !== null) {
            $parentRules[] = Rule::notIn([$categoryId]);
        }

        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:180', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($category)],
            'parent_id' => $parentRules,
        ];
    }
}
