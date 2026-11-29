<?php

namespace App\Http\Requests\RecurringBill;

use App\Support\Frequency as FrequencySupport;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class RecurringBillRequest extends FormRequest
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

        $this->merge([
            'auto_create' => $this->boolean('auto_create'),
            'due_day' => filled($this->input('due_day')) ? (int) $this->input('due_day') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rulesFor(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'amount' => ['nullable', 'integer', 'min:0'],
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query
                    ->where('user_id', $this->user()->id)
                    ->where('is_active', true)),
            ],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query
                    ->where('user_id', $this->user()->id)
                    ->where('type', \App\Models\Category::TYPE_EXPENSE)
                    ->where('is_active', true)),
            ],
            'frequency' => ['required', Rule::in(FrequencySupport::values())],
            'start_date' => ['required', 'date'],
            'due_day' => [
                'nullable',
                'integer',
                'between:1,31',
                Rule::requiredIf(fn () => $this->input('frequency') === FrequencySupport::MONTHLY),
            ],
            'auto_create' => ['boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
