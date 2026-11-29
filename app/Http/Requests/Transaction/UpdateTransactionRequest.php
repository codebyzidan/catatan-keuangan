<?php

namespace App\Http\Requests\Transaction;

use App\Models\Transaction;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateTransactionRequest extends TransactionRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        abort_unless(
            $transaction instanceof Transaction && $transaction->user_id === $this->user()?->id,
            404
        );

        return true;
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $transaction = $this->route('transaction');

        if ($transaction instanceof Transaction) {
            $this->merge(['type' => $transaction->type]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Transaksi historis boleh tetap memakai akun/kategori yang sudah diarsipkan.
        return $this->commonRules(activeAccount: false, activeCategory: false);
    }
}
