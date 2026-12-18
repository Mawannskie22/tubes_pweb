<?php

namespace Database\Factories;

use App\Models\KelasPraktikum;
use App\Models\Kuis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kuis>
 */
class KuisFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['kelas_praktikum_id' => KelasPraktikum::factory(), 'judul' => fake()->sentence(3), 'mulai_at' => now()->subHour(), 'selesai_at' => now()->addHour(), 'durasi_menit' => 30, 'max_attempts' => 3];
    }

    public function published(): static
    {
        return $this->state(['published_at' => now()]);
    }
}
