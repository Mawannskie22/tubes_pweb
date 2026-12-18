<?php

namespace Database\Factories;

use App\Models\KelasPraktikum;
use App\Models\MateriPraktikum;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MateriPraktikum> */
class MateriPraktikumFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kelas_praktikum_id' => KelasPraktikum::factory(),
            'judul' => fake()->sentence(4),
            'deskripsi' => fake()->paragraph(),
            'file_path' => 'materi-praktikum/'.fake()->uuid().'.pdf',
        ];
    }

    public function published(): static
    {
        return $this->state(['published_at' => now()]);
    }
}
