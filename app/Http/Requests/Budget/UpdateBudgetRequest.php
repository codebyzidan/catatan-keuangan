<?php

namespace App\Http\Requests\Budget;

use App\Models\Budget;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateBudgetRequest extends BudgetRequest
{
    public function authorize(): bool
    {
        $budget = $this->route('budget');

        abort_unless(
            $budget instanceof Budget && $budget->user_id === $this->user()?->id,
            404
        );

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $budget = $this->route('budget');

        return $this->rulesFor($budget instanceof Budget ? $budget : null);
    }
}
