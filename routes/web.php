<?php

use App\Http\Controllers\Admin\MataKuliahController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$screens = [
    'praktikan' => [
        'dashboard' => ['Beranda praktikan', 'Tugas, kuis, dan hasil kelasmu.'],
        'tugas' => ['Tugas', 'Daftar pekerjaan kelas, status pengumpulan, dan sisa kesempatan.'],
        'detail-tugas' => ['TP 04 · Validasi Form', 'Pemrograman Web · Praktikum 24-04'],
        'tugas-ditutup' => ['Tugas ditutup', 'TP 02 · Array & Loop · Pemrograman Web 24-04'],
        'kuis' => ['Kuis', 'Lihat jadwal, progres, dan hasil kuis kelas.'],
        'kerjakan-kuis' => ['Kuis 04 · DOM & Event', 'Pemrograman Web · Attempt 1 dari 3'],
        'materi' => ['Materi pembelajaran', 'Pemrograman Web · Kelas Praktikum 24-04'],
        'nilai' => ['Nilai dan umpan balik', 'Rekap nilai Pemrograman Web · Praktikum 24-04'],
    ],
    'asprak' => [
        'dashboard' => ['Penilaian', 'Periksa hasil pengumpulan berdasarkan bukti submission.'],
        'antrean' => ['Antrean penilaian', 'Pemrograman Web · 24-04 · Prioritaskan submission yang belum diperiksa.'],
        'review' => ['Review submission', 'Aditya Pratama · TP 04 Validasi Form · dikirim 08 Nov, 19.42'],
        'tugas' => ['Kelola tugas', 'Buat tugas, atur tenggat, tipe submission, dan test case.'],
        'kuis' => ['Kelola kuis', 'Susun soal, opsi jawaban, jadwal, durasi, dan batas attempt.'],
        'rekap' => ['Rekap nilai kelas', 'Pemrograman Web · 24-04 · Nilai tertinggi per tugas / kuis.'],
    ],
    'admin' => [
        'dashboard' => ['Ringkasan sistem', 'Enrollment dan kelas aktif di Telkom University.'],
        'pengguna' => ['Pengguna dan peran', 'Kelola akun LMS, akses role, dan status pengguna.'],
        'kelas' => ['Mata kuliah dan kelas', 'Atur kelas praktikum, asisten, semester, dan komposisi nilai.'],
        'enrollment' => ['Enrollment praktikan', 'Pasangkan mahasiswa dengan kelas praktikum dan tinjau permintaan masuk.'],
    ],
];

Route::redirect('/', '/login');

Route::get('/login', function () {
    if (Auth::check()) {
        return redirect()->route('lms.screen', ['role' => 'admin', 'page' => 'dashboard']);
    }

    return view('lms.login');
})->name('login');

Route::post('/login', [LoginController::class, 'store'])->name('login.store');

Route::get('/admin/mata-kuliah', [MataKuliahController::class, 'index'])->name('admin.mata-kuliah.index');
Route::post('/admin/mata-kuliah', [MataKuliahController::class, 'store'])->name('admin.mata-kuliah.store');

Route::get('/{role}/{page}', function (string $role, string $page) use ($screens) {
    abort_unless(isset($screens[$role][$page]), 404);

    return view('lms.screen', [
        'role' => $role,
        'page' => $page,
        'title' => $screens[$role][$page][0],
        'subtitle' => $screens[$role][$page][1],
    ]);
})->name('lms.screen');
