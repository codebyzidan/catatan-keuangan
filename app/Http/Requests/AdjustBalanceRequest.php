<?php

namespace App\Http\Requests;

use App\Models\Account;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AdjustBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->route('account');

        abort_unless(
            $account instanceof Account && $account->user_id === $this->user()?->id,
            404
        );

        return true;
    }

    protected function prepareForValidation(): void
    {
        $balance = $this->input('actual_balance');

        if (is_string($balance) || is_int($balance) || $balance === null) {
            $this->merge(['actual_balance' => Money::parse($balance)]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'actual_balance' => ['required', 'integer'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
