<?php

namespace Database\Factories;

use App\Models\News;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<News>
 */
class NewsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = $this->faker->realText(50);

        return [
            'title' => $title,
            'description' => $this->faker->realText(500),
            // realText бере уривки з малого корпусу, і заголовки повторюються: суфікс тримає slug унікальним (unique-індекс)
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1, 999999),
            'views_count' => rand(0, 100),
            'publish' => $this->faker->boolean(80),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
