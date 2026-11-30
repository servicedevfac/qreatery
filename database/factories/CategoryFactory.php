<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Restaurant;
use App\PreparationStation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'restaurant_id' => Restaurant::factory(),
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'description' => fake()->optional()->sentence(),
            'preparation_station' => PreparationStation::Kitchen->value,
            'position' => 0,
            'is_active' => true,
            'archived_at' => null,
        ];
    }
}
