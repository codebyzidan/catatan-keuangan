<?php

namespace Database\Factories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => 'budget_threshold',
            'title' => 'Anggaran hampir habis',
            'body' => 'Anggaran sudah terpakai 80%.',
            'related_type' => 'budget',
            'related_id' => null,
            'dedupe_key' => null,
            'read_at' => null,
        ];
    }
}
