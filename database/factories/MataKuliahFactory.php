<?php

namespace Database\Factories;

use App\Models\MataKuliah;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MataKuliah>
 */
class MataKuliahFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => Str::upper(fake()->unique()->bothify('??-###')),
            'nama' => fake()->words(3, true),
            'sks' => fake()->numberBetween(2, 4),
            'semester' => fake()->randomElement(['Ganjil', 'Genap']),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the mata kuliah has no active class yet.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
