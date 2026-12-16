<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\NaijaKitchenPayment>
 */
class NaijaKitchenPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'naija_kitchen_user_id' => \App\Models\NaijaKitchenUser::factory(),
            'reference' => 'NKP-'.fake()->unique()->bothify('################'),
            'plan_name' => 'Monthly',
            'interval' => 'month',
            'length' => 1,
            'price' => 1500,
            'amount' => 1500,
            'status' => 'pending',
        ];
    }
}
