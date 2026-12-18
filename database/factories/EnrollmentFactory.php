<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Enrollment> */
class EnrollmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kelas_praktikum_id' => KelasPraktikum::factory(),
            'praktikan_id' => User::factory()->withRole(UserRole::Praktikan),
            'status' => EnrollmentStatus::Pending,
            'requested_at' => now(),
        ];
    }

    public function reviewedAs(EnrollmentStatus $status): static
    {
        return $this->state([
            'status' => $status,
            'reviewed_by' => User::factory()->withRole(UserRole::Admin),
            'reviewed_at' => now(),
        ]);
    }
}
