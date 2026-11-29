<?php

namespace App\Http\Requests\Account;

use App\Models\Account;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $data = [
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'initial_balance' => Money::parse($this->input('initial_balance')),
        ];

        foreach (['color', 'icon'] as $field) {
            if ($this->has($field)) {
                $data[$field] = $this->input($field) ?: null;
            }
        }

        if ($this->has('sort_order')) {
            $data['sort_order'] = (int) $this->input('sort_order');
        }

        $this->merge($data);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rulesFor(?Account $account = null, bool $withInitialBalance = true): array
    {
        $rules = [
            'name' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($account): void {
                    $exists = Account::query()
                        ->forUser($this->user())
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)])
                        ->when($account, fn ($query) => $query->whereKeyNot($account->getKey()))
                        ->exists();

                    if ($exists) {
                        $fail('Nama akun sudah digunakan.');
                    }
                },
            ],
            'type' => ['required', Rule::in(array_keys(Account::TYPES))],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];

        if ($withInitialBalance) {
            $rules['initial_balance'] = ['required', 'integer'];
        }

        return $rules;
    }
}
