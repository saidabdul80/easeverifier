<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\NaijaKitchenPlan>
 */
class NaijaKitchenPlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Monthly',
            'interval' => 'month',
            'length' => 1,
            'price' => 1500,
            'is_active' => true,
        ];
    }
}
