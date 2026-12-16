<?php

namespace Database\Factories;

use App\Models\NaijaKitchenUser;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\NaijaKitchenFeedback>
 */
class NaijaKitchenFeedbackFactory extends Factory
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
            'category' => 'idea',
            'message' => fake()->sentence(),
        ];
    }
}
