<?php

namespace App\Http\Requests\Debt;

use App\Models\Debt;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDebtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $principal = $this->input('principal');

        if (is_string($principal) || is_int($principal) || $principal === null) {
            $this->merge(['principal' => Money::parse($principal)]);
        }

        $this->merge(['record_to_balance' => $this->boolean('record_to_balance')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(Debt::TYPES))],
            'counterparty' => ['required', 'string', 'max:100'],
            'principal' => ['required', 'integer', 'min:1'],
            'account_id' => [
                Rule::requiredIf(fn () => $this->boolean('record_to_balance')),
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query->where('user_id', $this->user()->id)),
            ],
            'record_to_balance' => ['boolean'],
            'start_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
