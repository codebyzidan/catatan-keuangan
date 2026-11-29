<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringBill;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecurringBill>
 */
class RecurringBillFactory extends Factory
{
    protected $model = RecurringBill::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, true),
            'amount' => fake()->numberBetween(50_000, 500_000),
            'account_id' => Account::factory(),
            'category_id' => Category::factory(),
            'frequency' => 'monthly',
            'start_date' => now()->toDateString(),
            'due_day' => now()->day,
            'auto_create' => true,
            'status' => RecurringBill::STATUS_ACTIVE,
            'next_run_date' => now()->toDateString(),
            'last_generated_at' => null,
            'note' => null,
        ];
    }
}
