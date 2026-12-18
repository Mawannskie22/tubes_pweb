<?php

namespace Database\Seeders;

use App\Models\KelasPraktikum;
use App\Models\MateriPraktikum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class MateriPraktikumSeeder extends Seeder
{
    public function run(): void
    {
        $kelas = KelasPraktikum::query()->orderBy('id')->first();
        $path = 'materi-praktikum/modul-pengantar.pdf';

        if ($kelas !== null && Storage::disk('local')->exists($path)) {
            MateriPraktikum::firstOrCreate([
                'kelas_praktikum_id' => $kelas->id,
                'judul' => 'Modul pengantar',
            ], ['file_path' => $path]);
        }
    }
}
