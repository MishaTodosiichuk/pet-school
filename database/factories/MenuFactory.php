<?php

namespace Database\Factories;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = $this->faker->sentence(3);

        return [
            'title' => $title,
            // Суфікс тримає slug унікальним (unique-індекс), навіть якщо faker повторить заголовок
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1, 999999),
            'parent_id' => null,
        ];
    }
}
