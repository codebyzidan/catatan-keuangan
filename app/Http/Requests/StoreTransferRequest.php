<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransferRequest extends FormRequest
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
    public function rules(): array
    {
        $accountExists = fn ($query) => $query
            ->where('user_id', $this->user()->id)
            ->where('is_active', true);

        return [
            'from_account_id' => ['required', 'integer', 'different:to_account_id', Rule::exists('accounts', 'id')->where($accountExists)],
            'to_account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where($accountExists)],
            'amount' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
