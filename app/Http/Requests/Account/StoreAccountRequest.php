<?php

namespace App\Http\Requests\Account;

use Illuminate\Contracts\Validation\ValidationRule;

class StoreAccountRequest extends AccountRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->rulesFor();
    }
}
