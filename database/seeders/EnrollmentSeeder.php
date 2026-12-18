<?php

namespace Database\Seeders;

use App\Actions\ManageEnrollment;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\User;
use Illuminate\Database\Seeder;

class EnrollmentSeeder extends Seeder
{
    public function run(ManageEnrollment $manageEnrollment): void
    {
        $kelas = KelasPraktikum::query()->openForEnrollment()->orderBy('id')->first();
        $student = User::query()->activePraktikan()->orderBy('id')->first();

        if ($kelas === null || $student === null) {
            return;
        }

        if (! Enrollment::query()->whereBelongsTo($kelas, 'kelasPraktikum')->whereBelongsTo($student, 'praktikan')->exists()) {
            $manageEnrollment->register($kelas->id, $student->id);
        }
    }
}
