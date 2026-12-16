<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\NaijaKitchenSubscription>
 */
class NaijaKitchenSubscriptionFactory extends Factory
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
            'source' => 'paid',
            'label' => 'Monthly',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ];
    }
}
