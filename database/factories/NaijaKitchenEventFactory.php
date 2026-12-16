<?php

namespace Database\Factories;

use App\Models\NaijaKitchenUser;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\NaijaKitchenEvent>
 */
class NaijaKitchenEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'naija_kitchen_user_id' => NaijaKitchenUser::factory(),
            'uuid' => fake()->uuid(),
            'type' => 'app_open',
            'occurred_at' => now(),
        ];
    }
}
