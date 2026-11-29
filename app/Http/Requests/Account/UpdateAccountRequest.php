<?php

namespace App\Http\Requests\Account;

use App\Models\Account;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateAccountRequest extends AccountRequest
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

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $account = $this->route('account');

        return $this->rulesFor($account instanceof Account ? $account : null, withInitialBalance: false);
    }
}
