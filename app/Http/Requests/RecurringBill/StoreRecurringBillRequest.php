<?php

namespace App\Http\Requests\RecurringBill;

use Illuminate\Contracts\Validation\ValidationRule;

class StoreRecurringBillRequest extends RecurringBillRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->rulesFor();
    }
}
