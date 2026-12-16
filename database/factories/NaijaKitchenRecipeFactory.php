<?php

namespace Database\Factories;

use App\Models\NaijaKitchenRecipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\NaijaKitchenRecipe>
 */
class NaijaKitchenRecipeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(5000, 900000);

        return [
            'recipe_id' => "r{$number}",
            'number' => $number,
            'title' => fake()->words(3, true),
            'category' => 'Soups',
            'minutes' => 45,
            'ingredients' => ['2 cups of rice'],
            'steps' => [['Cook', 'Boil the rice.']],
            'serve_with' => [],
            'tips' => [],
            'roles' => ['main'],
            'items' => [['n' => 'Rice', 'k' => 'main']],
            'status' => NaijaKitchenRecipe::PUBLISHED,
        ];
    }
}
