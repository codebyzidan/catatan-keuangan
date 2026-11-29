<?php

namespace App\Http\Requests\Category;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateCategoryRequest extends CategoryRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        abort_unless(
            $category instanceof Category && $category->user_id === $this->user()?->id,
            404
        );

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('category');

        return $this->rulesFor($category instanceof Category ? $category : null);
    }
}
