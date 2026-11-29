<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'parent_id' => null,
            'name' => fake()->unique()->words(2, true),
            'type' => Category::TYPE_EXPENSE,
            'icon' => 'banknotes',
            'color' => '#24406B',
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function income(): static
    {
        return $this->state(fn () => ['type' => Category::TYPE_INCOME]);
    }

    public function childOf(Category $parent): static
    {
        return $this->state(fn () => [
            'parent_id' => $parent->id,
            'user_id' => $parent->user_id,
            'type' => $parent->type,
        ]);
    }
}
