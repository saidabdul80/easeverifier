<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\NaijaKitchenUser>
 */
class NaijaKitchenUserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'google_id' => fake()->unique()->numerify('#####################'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'app_version' => '1.0',
            'last_seen_at' => now(),
        ];
    }
}
