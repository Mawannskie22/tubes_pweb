<?php

use App\Actions\AcademicOverview;
use App\Enums\UserRole;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\EnrollmentImportController;
use App\Http\Controllers\Admin\HelpRequestController as AdminHelpRequestController;
use App\Http\Controllers\Admin\KelasPraktikumController;
use App\Http\Controllers\Admin\MataKuliahController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Asprak\AlgorithmReviewController;
use App\Http\Controllers\Asprak\KuisController as AsprakKuisController;
use App\Http\Controllers\Asprak\MateriController as AsprakMateriController;
use App\Http\Controllers\Asprak\RekapController as AsprakRekapController;
use App\Http\Controllers\Asprak\SubmissionController as AsprakSubmissionController;
use App\Http\Controllers\Asprak\TugasController as AsprakTugasController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\HelpRequestController;
use App\Http\Controllers\Praktikan\EnrollmentController as PraktikanEnrollmentController;
use App\Http\Controllers\Praktikan\KuisController as PraktikanKuisController;
use App\Http\Controllers\Praktikan\MateriController as PraktikanMateriController;
use App\Http\Controllers\Praktikan\NilaiController as PraktikanNilaiController;
use App\Http\Controllers\Praktikan\SubmissionController as PraktikanSubmissionController;
use App\Http\Controllers\Praktikan\TugasController as PraktikanTugasController;
use App\Http\Controllers\Superadmin\AslabController as SuperadminAslabController;
use App\Http\Controllers\Superadmin\DashboardController as SuperadminDashboardController;
use App\Http\Controllers\Superadmin\PenugasanAsprakController;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Support\Facades\Route;

/*
 * Peta fitur LMS Labor
 *
 * Di VS Code, tekan Ctrl+Shift+F dan cari penanda lengkap, misalnya [FITUR: JUDGE0].
 * Ikuti rute ke controller. Buka Request untuk validasi, Action untuk aturan bisnis
 * dan resources/views/lms untuk tampilan Blade masing-masing peran.
 *
 * Akun       LOGIN, AKSES, RESET PASSWORD, BANTUAN
 * Pengelola  DASHBOARD, ASLAB, PENUGASAN, PENGGUNA, MATA KULIAH, KELAS
 * Peserta    ENROLLMENT, IMPOR CSV, MATERI
 * Tugas      TUGAS, TEST CASE, PENGUMPULAN, JUDGE0, NILAI MANUAL
 * Evaluasi   KUIS, NILAI KUIS, REKAP NILAI, EKSPOR CSV
 * Pendukung  DATABASE, DEMO, NAVIGASI, TAMPILAN
 *
 * Penilaian otomatis: SubmitTaskAttempt mengantrekan kiriman, Judge0Client
 * menjalankan kode di Judge0, lalu JudgeAlgorithmSubmission menghitung nilai.
 */

$screens = [
    'praktikan' => [
        'dashboard' => ['Beranda praktikan', 'Tugas, kuis, dan hasil kelasmu.'],
    ],
    'asprak' => [
        'dashboard' => ['Penilaian', 'Periksa hasil pengumpulan berdasarkan bukti submission.'],
    ],
];

Route::redirect('/', '/login');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'lms.login')->name('login');
    // [FITUR: LOGIN] Form masuk dikirim ke LoginController::store. Pembatasan percobaan ada di AppServiceProvider.
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'create'])->name('password.request');
    // [FITUR: RESET PASSWORD] Kirim tautan lewat sendLink, lalu proses token dan kata sandi baru lewat update.
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'sendLink'])->middleware('throttle:recovery')->name('password.email');
    Route::get('/reset-kata-sandi/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-kata-sandi', [PasswordResetController::class, 'update'])->middleware('throttle:recovery')->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
// [FITUR: BANTUAN] Pesan dari halaman akses masuk ke daftar bantuan Admin.
Route::get('/bantuan', [HelpRequestController::class, 'create'])->name('help.create');
Route::post('/bantuan', [HelpRequestController::class, 'store'])->middleware('throttle:help')->name('help.store');

// [FITUR: AKSES] Setiap grup memeriksa sesi dan peran. SuperAdmin adalah Dosen Koordinator.
Route::prefix('superadmin')
    ->name('superadmin.')
    ->middleware(['auth', EnsureUserHasRole::class.':'.UserRole::SuperAdmin->value])
    ->group(function (): void {
        Route::get('/dashboard', SuperadminDashboardController::class)->name('dashboard.index');
        // [FITUR: ASLAB] Dosen Koordinator mengelola akun Aslab yang memiliki peran Admin.
        Route::resource('aslab', SuperadminAslabController::class)
            ->parameters(['aslab' => 'user'])
            ->only(['index', 'create', 'store', 'edit', 'update']);
        Route::patch('/aslab/{user}/nonaktifkan', [SuperadminAslabController::class, 'deactivate'])->name('aslab.deactivate');
        Route::patch('/aslab/{user}/aktifkan', [SuperadminAslabController::class, 'activate'])->name('aslab.activate');
        // [FITUR: PENUGASAN] Pilih Asprak untuk setiap kelas praktikum.
        Route::resource('penugasan', PenugasanAsprakController::class)
            ->parameters(['penugasan' => 'kelas'])
            ->only(['index', 'edit', 'update']);
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', EnsureUserHasRole::class.':'.UserRole::Admin->value])
    ->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard.index');
        Route::get('/bantuan', [AdminHelpRequestController::class, 'index'])->name('bantuan.index');
        Route::get('/bantuan/{bantuan}', [AdminHelpRequestController::class, 'show'])->name('bantuan.show');
        Route::patch('/bantuan/{bantuan}', [AdminHelpRequestController::class, 'update'])->name('bantuan.update');
        // [FITUR: PENGGUNA] Admin mengelola akun Praktikan dan Asprak.
        Route::resource('pengguna', UserController::class)
            ->parameters(['pengguna' => 'user'])
            ->only(['index', 'create', 'store', 'edit', 'update']);
        Route::patch('/pengguna/{user}/nonaktifkan', [UserController::class, 'deactivate'])->name('pengguna.deactivate');
        // [FITUR: MATA KULIAH] Data induk mata kuliah dan perubahan status aktif.
        Route::get('/mata-kuliah', [MataKuliahController::class, 'index'])->name('mata-kuliah.index');
        Route::post('/mata-kuliah', [MataKuliahController::class, 'store'])->name('mata-kuliah.store');
        Route::get('/mata-kuliah/{mataKuliah}/edit', [MataKuliahController::class, 'edit'])->name('mata-kuliah.edit');
        Route::patch('/mata-kuliah/{mataKuliah}', [MataKuliahController::class, 'update'])->name('mata-kuliah.update');
        Route::patch('/mata-kuliah/{mataKuliah}/status', [MataKuliahController::class, 'updateStatus'])->name('mata-kuliah.status.update');
        // [FITUR: KELAS] Kelas menghubungkan mata kuliah dengan periode dan bobot penilaian.
        Route::resource('kelas', KelasPraktikumController::class)
            ->parameters(['kelas' => 'kelas'])
            ->only(['index', 'create', 'store', 'edit', 'update']);
        // [FITUR: ENROLLMENT] Admin bisa mendaftarkan peserta langsung atau meninjau permintaan.
        Route::get('/enrollment', [EnrollmentController::class, 'index'])->name('enrollment.index');
        Route::get('/enrollment/create', [EnrollmentController::class, 'create'])->name('enrollment.create');
        Route::post('/enrollment', [EnrollmentController::class, 'store'])->name('enrollment.store');
        // [FITUR: IMPOR CSV] Pratinjau dan konfirmasi impor memakai dua permintaan POST terpisah.
        Route::get('/enrollment/impor', [EnrollmentImportController::class, 'index'])->name('enrollment.import.index');
        Route::post('/enrollment/impor/pratinjau', [EnrollmentImportController::class, 'preview'])->name('enrollment.import.preview');
        Route::post('/enrollment/impor', [EnrollmentImportController::class, 'store'])->name('enrollment.import.store');
        Route::get('/enrollment/{enrollment}', [EnrollmentController::class, 'review'])->name('enrollment.review');
        Route::patch('/enrollment/{enrollment}', [EnrollmentController::class, 'update'])->name('enrollment.update');
    });

Route::prefix('asprak')
    ->name('asprak.')
    ->middleware(['auth', EnsureUserHasRole::class.':'.UserRole::Asprak->value])
    ->group(function (): void {
        // [FITUR: TUGAS] Pembuatan dan penyuntingan tugas oleh Asprak.
        Route::resource('tugas', AsprakTugasController::class)->parameters(['tugas' => 'tugas'])
            ->only(['index', 'create', 'store', 'edit', 'update']);
        // [FITUR: MATERI] Asprak mengelola berkas. Praktikan mengunduh lewat rute materi di bawah.
        Route::resource('materi', AsprakMateriController::class)->parameters(['materi' => 'materi'])
            ->only(['index', 'create', 'store', 'edit', 'update']);
        Route::get('/antrean', [AsprakSubmissionController::class, 'index'])->name('antrean.index');
        Route::get('/antrean/{submission}', [AsprakSubmissionController::class, 'show'])->name('antrean.show');
        // [FITUR: NILAI MANUAL] Asprak menyimpan nilai dan umpan balik untuk satu percobaan.
        Route::patch('/antrean/{submission}', [AsprakSubmissionController::class, 'update'])->name('antrean.update');
        // [FITUR: JUDGE0] Jalankan ulang penilaian kode yang gagal diproses.
        Route::post('/antrean/{submission}/ulangi-penilaian', [AlgorithmReviewController::class, 'store'])->name('antrean.retry');
        Route::get('/antrean/{submission}/unduh', [AsprakSubmissionController::class, 'download'])->name('antrean.download');
        // [FITUR: KUIS] Konfigurasi kuis, soal, opsi, kunci jawaban dan poin.
        Route::resource('kuis', AsprakKuisController::class)->parameters(['kuis' => 'kuis'])
            ->only(['index', 'create', 'store', 'edit', 'update']);
        Route::get('/rekap', [AsprakRekapController::class, 'index'])->name('rekap.index');
        // [FITUR: EKSPOR CSV] Unduh laporan kelas yang diajar Asprak.
        Route::get('/rekap/{kelas}/ekspor', [AsprakRekapController::class, 'export'])->name('rekap.export');
    });

Route::prefix('praktikan')
    ->name('praktikan.')
    ->middleware(['auth', EnsureUserHasRole::class.':'.UserRole::Praktikan->value])
    ->group(function (): void {
        Route::get('/enrollment', [PraktikanEnrollmentController::class, 'index'])->name('enrollment.index');
        // [FITUR: ENROLLMENT] Praktikan mengajukan pendaftaran untuk ditinjau Admin.
        Route::post('/enrollment', [PraktikanEnrollmentController::class, 'store'])->name('enrollment.store');
        Route::resource('tugas', PraktikanTugasController::class)->parameters(['tugas' => 'tugas'])->only(['index', 'show']);
        // [FITUR: PENGUMPULAN] Repository, berkas dan kode masuk melalui rute yang sama.
        Route::post('/tugas/{tugas}/submission', [PraktikanSubmissionController::class, 'store'])->name('submission.store');
        Route::get('/submission/{submission}/status', [PraktikanSubmissionController::class, 'status'])->name('submission.status');
        Route::get('/submission/{submission}/unduh', [PraktikanSubmissionController::class, 'download'])->name('submission.download');
        Route::get('/materi', [PraktikanMateriController::class, 'index'])->name('materi.index');
        Route::get('/materi/{materi}/unduh', [PraktikanMateriController::class, 'download'])->name('materi.download');
        Route::get('/kuis', [PraktikanKuisController::class, 'index'])->name('kuis.index');
        // [FITUR: KUIS] Mulai atau lanjutkan percobaan sebelum mengirim jawaban.
        Route::post('/kuis/{kuis}/mulai', [PraktikanKuisController::class, 'start'])->name('kuis.start');
        Route::get('/kuis/{kuis}/attempt/{attempt}', [PraktikanKuisController::class, 'show'])->name('kuis.attempt.show');
        // [FITUR: NILAI KUIS] KuisController::submit meneruskan jawaban ke CompleteQuizAttempt.
        Route::post('/kuis/{kuis}/attempt/{attempt}', [PraktikanKuisController::class, 'submit'])->name('kuis.attempt.submit');
        Route::get('/kuis/{kuis}/hasil', [PraktikanKuisController::class, 'results'])->name('kuis.results');
        // [FITUR: REKAP NILAI] Praktikan melihat nilai sendiri dari laporan yang juga dipakai Asprak.
        Route::get('/nilai', [PraktikanNilaiController::class, 'index'])->name('nilai.index');
        Route::redirect('/detail-tugas', '/praktikan/tugas')->name('tugas.legacy-detail');
        Route::redirect('/tugas-ditutup', '/praktikan/tugas')->name('tugas.legacy-closed');
    });

// [FITUR: DASHBOARD] Beranda Praktikan dan Asprak memakai AcademicOverview. Pengelola punya controller masing-masing.
Route::get('/{role}/{page}', function (string $role, string $page) use ($screens) {
    abort_unless(isset($screens[$role][$page]), 404);

    return view('lms.screen', app(AcademicOverview::class)->forUser(request()->user()) + [
        'role' => $role,
        'page' => $page,
        'title' => $screens[$role][$page][0],
        'subtitle' => $screens[$role][$page][1],
    ]);
})->whereIn('role', [UserRole::Praktikan->value, UserRole::Asprak->value])
    ->middleware(['auth', EnsureUserHasRole::class])
    ->name('lms.screen');
