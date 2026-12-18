<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\AttemptKuis;
use App\Models\Kuis;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttemptKuis>
 */
class AttemptKuisFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['kuis_id' => Kuis::factory(), 'praktikan_id' => User::factory()->withRole(UserRole::Praktikan), 'attempt_number' => 1, 'started_at' => now(), 'expires_at' => now()->addMinutes(30)];
    }
}
