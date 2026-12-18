<?php

namespace Database\Factories;

use App\Models\KelasPraktikum;
use App\Models\TugasPraktikum;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TugasPraktikum> */
class TugasPraktikumFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kelas_praktikum_id' => KelasPraktikum::factory(),
            'judul' => fake()->sentence(4),
            'deskripsi' => fake()->paragraph(),
            'jenis' => 'TP',
            'tipe_pengumpulan' => 'repository',
            'tenggat_at' => now()->addWeek(),
        ];
    }

    public function published(): static
    {
        return $this->state(['published_at' => now()]);
    }
}
