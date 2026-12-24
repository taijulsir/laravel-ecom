<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->words(3, true));
        $sku = 'SKU-'.fake()->unique()->numerify('########');

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name.'-'.$sku),
            'sku' => $sku,
            'description' => fake()->paragraph(),
            'price_cents' => fake()->numberBetween(500, 50000),
            'stock' => fake()->numberBetween(10, 100),
            'status' => ProductStatus::Published,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => ProductStatus::Draft]);
    }
}
