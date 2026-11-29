<?php

namespace App\Http\Requests\Debt;

use App\Models\Debt;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDebtPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $debt = $this->route('debt');

        abort_unless(
            $debt instanceof Debt && $debt->user_id === $this->user()?->id,
            404
        );

        return true;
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
        $debt = $this->route('debt');

        return [
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query
                    ->where('user_id', $this->user()->id)
                    ->where('is_active', true)),
            ],
            'amount' => [
                'required',
                'integer',
                'min:1',
                function (string $attribute, mixed $value, \Closure $fail) use ($debt): void {
                    if ($debt instanceof Debt && (int) $value > $debt->remainingAmount()) {
                        $fail('Nominal pembayaran melebihi sisa '.Money::format($debt->remainingAmount()).'.');
                    }
                },
            ],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
