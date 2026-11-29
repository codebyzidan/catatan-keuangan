<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Debt;
use App\Models\DebtPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DebtPayment>
 */
class DebtPaymentFactory extends Factory
{
    protected $model = DebtPayment::class;

    public function definition(): array
    {
        return [
            'debt_id' => Debt::factory(),
            'account_id' => Account::factory(),
            'transaction_id' => null,
            'amount' => fake()->numberBetween(10_000, 100_000),
            'date' => now()->toDateString(),
            'note' => null,
        ];
    }
}
