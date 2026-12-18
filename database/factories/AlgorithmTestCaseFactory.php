<?php

namespace Database\Factories;

use App\Models\AlgorithmTestCase;
use App\Models\TugasPraktikum;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlgorithmTestCase>
 */
class AlgorithmTestCaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['tugas_praktikum_id' => TugasPraktikum::factory(), 'urutan' => 1, 'stdin' => "2\n3\n", 'expected_output' => "5\n", 'poin' => 10, 'is_sample' => true];
    }
}
