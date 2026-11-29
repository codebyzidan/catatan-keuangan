<?php

namespace App\Http\Requests\RecurringBill;

use App\Models\RecurringBill;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RecordRecurringBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        $bill = $this->route('bill');

        abort_unless(
            $bill instanceof RecurringBill && $bill->user_id === $this->user()?->id,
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
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
