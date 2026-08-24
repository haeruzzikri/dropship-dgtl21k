<?php

namespace Database\Factories;

use App\Models\Discount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Discount>
 */
class DiscountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('PROMO####'),
            'type' => fake()->randomElement(['percentage', 'fixed']),
            'value' => fake()->numberBetween(5, 50),
            'min_order_amount' => null,
            'usage_limit' => null,
            'times_used' => 0,
            'valid_until' => null,
            'is_active' => true,
        ];
    }
}
