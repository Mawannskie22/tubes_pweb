<?php

namespace Database\Factories;

use App\Models\Kuis;
use App\Models\SoalKuis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SoalKuis>
 */
class SoalKuisFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['kuis_id' => Kuis::factory(), 'urutan' => 1, 'pertanyaan' => fake()->sentence(), 'opsi' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'], 'kunci' => 'B', 'poin' => 10];
    }
}
