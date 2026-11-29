<?php

namespace App\Http\Requests\Category;

use Illuminate\Contracts\Validation\ValidationRule;

class StoreCategoryRequest extends CategoryRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->rulesFor();
    }
}
