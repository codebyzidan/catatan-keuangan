<?php

namespace App\Http\Requests\RecurringBill;

use App\Models\RecurringBill;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateRecurringBillRequest extends RecurringBillRequest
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

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->rulesFor();
    }
}
