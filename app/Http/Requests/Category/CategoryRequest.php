<?php

namespace App\Http\Requests\Category;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $data = [
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'parent_id' => filled($this->input('parent_id')) ? (int) $this->input('parent_id') : null,
        ];

        foreach (['color', 'icon'] as $field) {
            if ($this->has($field)) {
                $data[$field] = $this->input($field) ?: null;
            }
        }

        if ($this->has('sort_order')) {
            $data['sort_order'] = (int) $this->input('sort_order');
        }

        $this->merge($data);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rulesFor(?Category $category = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($category): void {
                    $query = Category::query()
                        ->forUser($this->user())
                        ->where('type', $this->input('type'))
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)]);

                    if ($this->input('parent_id')) {
                        $query->where('parent_id', (int) $this->input('parent_id'));
                    } else {
                        $query->whereNull('parent_id');
                    }

                    if ($category) {
                        $query->whereKeyNot($category->getKey());
                    }

                    if ($query->exists()) {
                        $fail('Nama kategori sudah digunakan pada tingkat yang sama.');
                    }
                },
            ],
            'type' => [
                'required',
                Rule::in(array_keys(Category::TYPES)),
                function (string $attribute, mixed $value, \Closure $fail) use ($category): void {
                    if ($category && $value !== $category->type && $category->children()->exists()) {
                        $fail('Tipe tidak dapat diubah karena kategori memiliki subkategori.');
                    }
                },
            ],
            'parent_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($category): void {
                    if ($value === null) {
                        return;
                    }

                    if ($category && (int) $value === $category->getKey()) {
                        $fail('Kategori tidak boleh menjadi induk dirinya sendiri.');

                        return;
                    }

                    if ($category && $category->children()->exists()) {
                        $fail('Kategori yang memiliki subkategori harus tetap menjadi kategori utama.');

                        return;
                    }

                    $parent = Category::query()->forUser($this->user())->find($value);

                    if (! $parent) {
                        $fail('Kategori induk tidak ditemukan.');

                        return;
                    }

                    if ($parent->parent_id !== null) {
                        $fail('Subkategori tidak boleh memiliki subkategori lagi.');

                        return;
                    }

                    if ($parent->type !== $this->input('type')) {
                        $fail('Tipe kategori induk harus sama dengan kategori.');
                    }
                },
            ],
            'icon' => ['nullable', Rule::in(array_keys(Category::ICONS))],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
