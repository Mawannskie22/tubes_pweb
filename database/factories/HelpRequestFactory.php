<?php

namespace Database\Factories;

use App\Models\HelpRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HelpRequest>
 */
class HelpRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => fake()->name(), 'email' => fake()->safeEmail(), 'subject' => fake()->sentence(), 'message' => fake()->paragraph(), 'status' => 'open'];
    }
}
