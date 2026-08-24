<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->words(3, true);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::random(4),
            'description' => fake()->paragraph(),
            'price' => fake()->numberBetween(10000, 500000),
            'original_price' => null,
            'stock' => fake()->numberBetween(1, 100),
            'weight_grams' => fake()->numberBetween(100, 3000),
            // Sampel origin supplier (ID destinasi Komerce); override saat butuh skenario lain.
            'origin_destination_id' => '12645',
            'origin_label' => 'Jakarta Selatan',
            'is_active' => true,
        ];
    }
}
