<?php

namespace Database\Factories;

use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<KelasPraktikum> */
class KelasPraktikumFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'mata_kuliah_id' => MataKuliah::factory(),
            'kode' => fake()->unique()->numerify('24-####'),
            'semester' => fake()->randomElement(['Ganjil', 'Genap']),
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
            'bobot_tp' => 60,
            'bobot_tr' => 0,
            'bobot_kuis' => 40,
        ];
    }
}
