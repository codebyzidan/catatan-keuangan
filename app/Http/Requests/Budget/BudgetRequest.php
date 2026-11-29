<?php

namespace App\Http\Requests\Budget;

use App\Models\Budget;
use App\Models\Category;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class BudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $amount = $this->input('amount');

        if (is_string($amount) || is_int($amount) || $amount === null) {
            $this->merge(['amount' => Money::parse($amount)]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rulesFor(?Budget $budget = null): array
    {
        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query
                    ->where('user_id', $this->user()->id)
                    ->where('type', Category::TYPE_EXPENSE)),
                function (string $attribute, mixed $value, \Closure $fail) use ($budget): void {
                    $period = (string) $this->input('period');

                    $exists = Budget::query()
                        ->forUser($this->user())
                        ->where('category_id', $value)
                        ->where('period', $period)
                        ->when($budget, fn ($query) => $query->whereKeyNot($budget->getKey()))
                        ->exists();

                    if ($exists) {
                        $fail('Anggaran untuk kategori ini pada periode tersebut sudah ada.');
                    }
                },
            ],
            'period' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'amount' => ['required', 'integer', 'min:1'],
        ];
    }
}
