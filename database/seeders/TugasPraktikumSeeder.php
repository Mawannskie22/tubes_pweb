<?php

namespace Database\Seeders;

use App\Models\KelasPraktikum;
use App\Models\TugasPraktikum;
use Illuminate\Database\Seeder;

class TugasPraktikumSeeder extends Seeder
{
    public function run(): void
    {
        $kelas = KelasPraktikum::query()->orderBy('id')->first();

        if ($kelas !== null) {
            TugasPraktikum::firstOrCreate([
                'kelas_praktikum_id' => $kelas->id,
                'judul' => 'Latihan pertama',
            ], [
                'deskripsi' => 'Kerjakan latihan sesuai instruksi asisten praktikum.',
                'jenis' => 'TP',
                'tipe_pengumpulan' => 'repository',
                'tenggat_at' => now()->addWeek(),
            ]);
        }
    }
}
