<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\SubmissionTugas;
use App\Models\TugasPraktikum;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubmissionTugas>
 */
class SubmissionTugasFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['tugas_praktikum_id' => TugasPraktikum::factory(), 'praktikan_id' => User::factory()->withRole(UserRole::Praktikan), 'attempt_number' => 1, 'repository_url' => 'https://github.com/example/project'];
    }
}
