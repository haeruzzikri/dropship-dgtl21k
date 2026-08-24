<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_number' => fake()->unique()->bothify('DGT-######-####'),
            'user_id' => User::factory(),
            'total_product_amount' => 0,
            'shipping_fee' => 0,
            'shipping_markup' => 0,
            'discount_amount' => 0,
            'grand_total' => 0,
            'status' => 'pending',
        ];
    }
}
