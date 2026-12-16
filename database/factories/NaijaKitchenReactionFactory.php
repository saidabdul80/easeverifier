<?php

namespace Database\Factories;

use App\Models\NaijaKitchenUser;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\NaijaKitchenReaction>
 */
class NaijaKitchenReactionFactory extends Factory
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
            'recipe_id' => 'r128',
            'recipe_title' => 'Jollof Rice',
            'liked' => true,
            'rating' => null,
        ];
    }
}
