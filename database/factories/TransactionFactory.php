<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'account_id' => Account::factory(),
            'category_id' => Category::factory(),
            'type' => Transaction::TYPE_EXPENSE,
            'direction' => Transaction::DIRECTION_OUT,
            'amount' => fake()->numberBetween(10_000, 500_000),
            'date' => now()->toDateString(),
            'note' => null,
            'source' => Transaction::SOURCE_MANUAL,
            'transfer_group_id' => null,
            'recurring_bill_id' => null,
        ];
    }

    public function income(): static
    {
        return $this->state(fn () => [
            'type' => Transaction::TYPE_INCOME,
            'direction' => Transaction::DIRECTION_IN,
        ]);
    }

    public function expense(): static
    {
        return $this->state(fn () => [
            'type' => Transaction::TYPE_EXPENSE,
            'direction' => Transaction::DIRECTION_OUT,
        ]);
    }

    public function transferOut(string $group): static
    {
        return $this->state(fn () => [
            'type' => Transaction::TYPE_TRANSFER,
            'direction' => Transaction::DIRECTION_OUT,
            'category_id' => null,
            'transfer_group_id' => $group,
        ]);
    }

    public function transferIn(string $group): static
    {
        return $this->state(fn () => [
            'type' => Transaction::TYPE_TRANSFER,
            'direction' => Transaction::DIRECTION_IN,
            'category_id' => null,
            'transfer_group_id' => $group,
        ]);
    }

    public function adjustment(): static
    {
        return $this->state(fn () => [
            'source' => Transaction::SOURCE_ADJUSTMENT,
        ]);
    }
}
