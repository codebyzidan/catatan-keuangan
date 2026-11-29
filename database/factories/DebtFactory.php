<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Debt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Debt>
 */
class DebtFactory extends Factory
{
    protected $model = Debt::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => Debt::TYPE_DEBT,
            'counterparty' => fake()->name(),
            'principal' => fake()->numberBetween(100_000, 5_000_000),
            'account_id' => null,
            'principal_transaction_id' => null,
            'start_date' => now()->toDateString(),
            'due_date' => now()->addMonth()->toDateString(),
            'status' => Debt::STATUS_UNPAID,
            'note' => null,
        ];
    }

    public function receivable(): static
    {
        return $this->state(fn () => ['type' => Debt::TYPE_RECEIVABLE]);
    }
}
