<?php

namespace Database\Seeders;

use App\Models\MataKuliah;
use Illuminate\Database\Seeder;

class MataKuliahSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $courses = [
            ['kode' => 'PW-201', 'nama' => 'Pemrograman Web', 'sks' => 3, 'semester' => 'Ganjil', 'is_active' => true],
            ['kode' => 'BD-202', 'nama' => 'Basis Data', 'sks' => 3, 'semester' => 'Ganjil', 'is_active' => true],
            ['kode' => 'AP-203', 'nama' => 'Algoritma Pemrograman', 'sks' => 3, 'semester' => 'Ganjil', 'is_active' => true],
            ['kode' => 'SD-204', 'nama' => 'Struktur Data', 'sks' => 3, 'semester' => 'Genap', 'is_active' => false],
        ];

        foreach ($courses as $course) {
            MataKuliah::firstOrCreate(['kode' => $course['kode']], $course);
        }
    }
}
