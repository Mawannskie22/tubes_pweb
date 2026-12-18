<?php

namespace Database\Seeders;

use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use Illuminate\Database\Seeder;

class KelasPraktikumSeeder extends Seeder
{
    public function run(): void
    {
        $course = MataKuliah::query()->where('is_active', true)->firstWhere('kode', 'PW-201');

        if ($course === null) {
            return;
        }

        KelasPraktikum::firstOrCreate([
            'mata_kuliah_id' => $course->id,
            'kode' => '24-04',
            'semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ], [
            'is_active' => true,
            'bobot_tp' => 60,
            'bobot_tr' => 0,
            'bobot_kuis' => 40,
        ]);
    }
}
