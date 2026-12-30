<?php

namespace Database\Seeders;

use App\Actions\CompleteQuizAttempt;
use App\Actions\JudgeAlgorithmSubmission;
use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\HelpRequest;
use App\Models\KelasPraktikum;
use App\Models\Kuis;
use App\Models\MataKuliah;
use App\Models\MateriPraktikum;
use App\Models\SubmissionTugas;
use App\Models\TugasPraktikum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoSeeder extends Seeder
{
    /**
     * [FITUR: DEMO] Buat akun, kelas, pendaftaran, tugas dan kuis contoh. Kata sandi DEMO_PASSWORD dipakai saat membuat akun baru.
     */
    public function run(CompleteQuizAttempt $completeQuiz): void
    {
        if (! in_array(app()->environment(), ['local', 'testing'], true)) {
            return;
        }

        $password = config('demo.password');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Isi DEMO_PASSWORD di .env sebelum menjalankan DemoSeeder.');
        }

        $this->call(MataKuliahSeeder::class);

        $this->user('dosen.demo@kampus.test', 'Dr. Maya Pramesti', UserRole::SuperAdmin, null, $password);
        $admin = $this->user('admin.demo@kampus.test', 'Admin Demo Laboratorium', UserRole::Admin, null, $password);
        $asprakGo = $this->user('nadia.asprak@kampus.test', 'Nadia Putri', UserRole::Asprak, '202410101', $password);
        $asprakCpp = $this->user('raka.asprak@kampus.test', 'Raka Pratama', UserRole::Asprak, '202410102', $password);
        $this->user('farhan.asprak@kampus.test', 'Farhan Aditya', UserRole::Asprak, '202410103', $password);
        $alya = $this->user('alya.praktikan@kampus.test', 'Alya Maharani', UserRole::Praktikan, '202620101', $password);
        $bima = $this->user('bima.praktikan@kampus.test', 'Bima Saputra', UserRole::Praktikan, '202620102', $password);
        $citra = $this->user('citra.praktikan@kampus.test', 'Citra Ramadhani', UserRole::Praktikan, '202620103', $password);
        $dinda = $this->user('dinda.praktikan@kampus.test', 'Dinda Anindya', UserRole::Praktikan, '202620104', $password);

        $goClass = $this->kelas('AP-203', 'AP-A', 'Ganjil', $asprakGo);
        $cppClass = $this->kelas('SD-204', 'SD-A', 'Genap', $asprakCpp);
        $this->kelas('AP-203', 'AP-B', 'Ganjil');

        foreach ([$goClass, $cppClass] as $class) {
            $this->enroll($class, $alya, EnrollmentStatus::Approved, $admin);
            $this->enroll($class, $bima, EnrollmentStatus::Approved, $admin);
        }

        $this->enroll($goClass, $citra, EnrollmentStatus::Pending, $admin);
        $this->enroll($cppClass, $dinda, EnrollmentStatus::Rejected, $admin);

        $goTask = $this->task($goClass, 'TP 1 - Penjumlahan Dua Bilangan', 'TP', 'kode',
            "Baca dua bilangan bulat dari standard input, lalu cetak jumlahnya.\nInput: dua integer yang dipisahkan spasi atau baris baru.\nOutput: satu integer tanpa teks tambahan.", 21);
        $this->cases($goTask, [
            ['stdin' => "3 5\n", 'expected_output' => '8', 'poin' => 20, 'is_sample' => true],
            ['stdin' => "17 25\n", 'expected_output' => '42', 'poin' => 40, 'is_sample' => false],
            ['stdin' => "-8 3\n", 'expected_output' => '-5', 'poin' => 40, 'is_sample' => false],
        ]);

        $cppTask = $this->task($cppClass, 'TP 1 - Nilai Maksimum Array', 'TP', 'kode',
            "Baca N, kemudian N bilangan bulat. Cetak nilai terbesar.\nInput: N pada baris pertama (1 sampai 100), diikuti N integer.\nOutput: satu integer tanpa teks tambahan.", 21);
        $this->cases($cppTask, [
            ['stdin' => "5\n2 9 1 7 4\n", 'expected_output' => '9', 'poin' => 20, 'is_sample' => true],
            ['stdin' => "4\n-7 -2 -9 -3\n", 'expected_output' => '-2', 'poin' => 40, 'is_sample' => false],
            ['stdin' => "1\n42\n", 'expected_output' => '42', 'poin' => 40, 'is_sample' => false],
        ]);

        $goHomework = $this->task($goClass, 'TR 1 - Analisis Kompleksitas', 'TR', 'berkas',
            'Buat laporan PDF berisi kompleksitas waktu dan ruang pencarian linear, pencarian biner, dan pengurutan sederhana. Sertakan contoh input dan hasil.', 28);
        $cppHomework = $this->task($cppClass, 'TR 1 - Laporan Implementasi Stack', 'TR', 'berkas',
            'Implementasikan stack menggunakan array di C++, lalu kumpulkan laporan PDF berisi operasi push, pop, top, dan hasil pengujian stack kosong.', 28);
        $this->draftTask($goClass);

        $this->material($goClass, 'Modul 1 - Dasar Go dan Input Output', 'Variabel, tipe data, fmt.Fscan, dan contoh program penjumlahan.', 'go');
        $this->material($cppClass, 'Modul 1 - Array dan Perulangan C++', 'Array, perulangan, serta pencarian nilai maksimum.', 'cpp');

        $goQuiz = $this->quiz($goClass, 'Kuis 1 - Dasar Algoritma', [
            ['pertanyaan' => 'Apa keluaran dari 7 + 5?', 'opsi' => ['A' => '10', 'B' => '12', 'C' => '13', 'D' => '15'], 'kunci' => 'B', 'poin' => 40],
            ['pertanyaan' => 'Kompleksitas waktu pencarian linear pada N data adalah?', 'opsi' => ['A' => 'O(1)', 'B' => 'O(log N)', 'C' => 'O(N)', 'D' => 'O(N²)'], 'kunci' => 'C', 'poin' => 30],
            ['pertanyaan' => 'Di Go, fungsi untuk mencetak teks dan pindah baris adalah?', 'opsi' => ['A' => 'fmt.Println', 'B' => 'fmt.Scanln', 'C' => 'os.Open', 'D' => 'len'], 'kunci' => 'A', 'poin' => 30],
        ]);
        $cppQuiz = $this->quiz($cppClass, 'Kuis 1 - Dasar Struktur Data', [
            ['pertanyaan' => 'Prinsip pengambilan data pada stack adalah?', 'opsi' => ['A' => 'FIFO', 'B' => 'LIFO', 'C' => 'Acak', 'D' => 'Terurut'], 'kunci' => 'B', 'poin' => 40],
            ['pertanyaan' => 'Operasi untuk menambahkan elemen ke stack adalah?', 'opsi' => ['A' => 'pop', 'B' => 'top', 'C' => 'push', 'D' => 'erase'], 'kunci' => 'C', 'poin' => 30],
            ['pertanyaan' => 'Indeks elemen pertama array C++ adalah?', 'opsi' => ['A' => '0', 'B' => '1', 'C' => '-1', 'D' => 'N'], 'kunci' => 'A', 'poin' => 30],
        ]);
        $this->quiz($goClass, 'Kuis 2 - Algoritma dan Dasar Go', [
            ['pertanyaan' => 'Paket standar Go untuk membaca input dan mencetak output terformat adalah?', 'opsi' => ['A' => 'math', 'B' => 'fmt', 'C' => 'time', 'D' => 'strings'], 'kunci' => 'B', 'poin' => 10],
            ['pertanyaan' => 'Apa keluaran dari fmt.Println(3 * (2 + 4))?', 'opsi' => ['A' => '11', 'B' => '14', 'C' => '18', 'D' => '24'], 'kunci' => 'C', 'poin' => 10],
            ['pertanyaan' => 'Tipe data Go yang menyimpan nilai benar atau salah adalah?', 'opsi' => ['A' => 'bool', 'B' => 'int', 'C' => 'string', 'D' => 'float64'], 'kunci' => 'A', 'poin' => 10],
            ['pertanyaan' => 'Sintaks perulangan yang tersedia di Go adalah?', 'opsi' => ['A' => 'while', 'B' => 'repeat', 'C' => 'loop', 'D' => 'for'], 'kunci' => 'D', 'poin' => 10],
            ['pertanyaan' => 'Jika x := 7, berapa hasil x % 3?', 'opsi' => ['A' => '0', 'B' => '1', 'C' => '2', 'D' => '3'], 'kunci' => 'B', 'poin' => 10],
            ['pertanyaan' => 'Apa indeks pertama slice di Go?', 'opsi' => ['A' => '0', 'B' => '1', 'C' => '-1', 'D' => 'Panjang slice'], 'kunci' => 'A', 'poin' => 10],
            ['pertanyaan' => 'Fungsi bawaan Go untuk mendapatkan panjang slice adalah?', 'opsi' => ['A' => 'size', 'B' => 'count', 'C' => 'len', 'D' => 'length'], 'kunci' => 'C', 'poin' => 10],
            ['pertanyaan' => 'Berapa kompleksitas waktu pencarian linear pada N elemen dalam kasus terburuk?', 'opsi' => ['A' => 'O(1)', 'B' => 'O(log N)', 'C' => 'O(N)', 'D' => 'O(N log N)'], 'kunci' => 'C', 'poin' => 10],
            ['pertanyaan' => 'Pada algoritma pencarian biner, data harus dalam kondisi apa?', 'opsi' => ['A' => 'Acak', 'B' => 'Terurut', 'C' => 'Unik', 'D' => 'Berjumlah genap'], 'kunci' => 'B', 'poin' => 10],
            ['pertanyaan' => 'Apa keluaran dari fmt.Println(5 > 8)?', 'opsi' => ['A' => '5', 'B' => '8', 'C' => 'true', 'D' => 'false'], 'kunci' => 'D', 'poin' => 10],
        ]);
        $this->quiz($cppClass, 'Kuis 2 - Array, Stack, dan Queue C++', [
            ['pertanyaan' => 'Header C++ yang menyediakan std::vector adalah?', 'opsi' => ['A' => '<vector>', 'B' => '<array>', 'C' => '<stack>', 'D' => '<queue>'], 'kunci' => 'A', 'poin' => 10],
            ['pertanyaan' => 'Berapa indeks pertama array di C++?', 'opsi' => ['A' => '1', 'B' => '0', 'C' => '-1', 'D' => 'N'], 'kunci' => 'B', 'poin' => 10],
            ['pertanyaan' => 'Struktur data yang menerapkan prinsip LIFO adalah?', 'opsi' => ['A' => 'Queue', 'B' => 'Tree', 'C' => 'Stack', 'D' => 'Graph'], 'kunci' => 'C', 'poin' => 10],
            ['pertanyaan' => 'Operasi untuk mengambil elemen teratas stack adalah?', 'opsi' => ['A' => 'push', 'B' => 'front', 'C' => 'enqueue', 'D' => 'pop'], 'kunci' => 'D', 'poin' => 10],
            ['pertanyaan' => 'Struktur data yang menerapkan prinsip FIFO adalah?', 'opsi' => ['A' => 'Queue', 'B' => 'Stack', 'C' => 'Heap', 'D' => 'Set'], 'kunci' => 'A', 'poin' => 10],
            ['pertanyaan' => 'Operasi untuk menambah elemen ke akhir queue adalah?', 'opsi' => ['A' => 'pop', 'B' => 'push', 'C' => 'top', 'D' => 'erase'], 'kunci' => 'B', 'poin' => 10],
            ['pertanyaan' => 'Kompleksitas akses elemen array melalui indeks adalah?', 'opsi' => ['A' => 'O(N)', 'B' => 'O(log N)', 'C' => 'O(1)', 'D' => 'O(N log N)'], 'kunci' => 'C', 'poin' => 10],
            ['pertanyaan' => 'Method std::vector untuk menambah elemen di akhir adalah?', 'opsi' => ['A' => 'insert_front', 'B' => 'append', 'C' => 'enqueue', 'D' => 'push_back'], 'kunci' => 'D', 'poin' => 10],
            ['pertanyaan' => 'Untuk mengecek apakah std::stack kosong, method yang digunakan adalah?', 'opsi' => ['A' => 'empty', 'B' => 'clear', 'C' => 'size_of', 'D' => 'null'], 'kunci' => 'A', 'poin' => 10],
            ['pertanyaan' => 'Jika std::stack berisi 2 lalu 5, nilai yang dikembalikan top() adalah?', 'opsi' => ['A' => '2', 'B' => '5', 'C' => '7', 'D' => '0'], 'kunci' => 'B', 'poin' => 10],
        ]);

        $this->gradedFile($goHomework, $bima, $asprakGo, 1, 76, 'Analisis sudah benar, tetapi contoh pengujian masih kurang.');
        $this->gradedFile($goHomework, $bima, $asprakGo, 2, 89, 'Perbaikan lengkap dan contoh pengujian mudah diikuti.');
        $this->gradedFile($cppHomework, $bima, $asprakCpp, 1, 91, 'Operasi stack berjalan dan kasus stack kosong sudah ditangani.');
        $this->gradedQuiz($completeQuiz, $goQuiz, $bima, true);
        $this->gradedQuiz($completeQuiz, $cppQuiz, $bima, false);

        $this->codeSubmission($goTask, $bima, 'go', <<<'GO'
package main

import (
    "fmt"
    "os"
)

func main() {
    var a, b int
    fmt.Fscan(os.Stdin, &a, &b)
    fmt.Println(a + b)
}
GO);
        $this->codeSubmission($cppTask, $bima, 'cpp', <<<'CPP'
#include <iostream>

int main() {
    int n, value, maximum;
    std::cin >> n >> maximum;
    for (int i = 1; i < n; ++i) {
        std::cin >> value;
        if (value > maximum) maximum = value;
    }
    std::cout << maximum << '\n';
}
CPP);

        HelpRequest::query()->firstOrCreate(
            ['email' => $citra->email, 'subject' => 'Persetujuan enrollment praktikum'],
            ['user_id' => $citra->id, 'name' => $citra->name, 'message' => 'Saya sudah mendaftar kelas Algoritma Pemrograman. Mohon bantu cek status enrollment saya.', 'status' => 'open'],
        );
    }

    private function user(string $email, string $name, UserRole $role, ?string $nim, string $password): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->name = $name;
            $user->password = $password;
            $user->role = $role;
            $user->nim = $nim;
            $user->is_active = true;
            $user->email_verified_at = now();
            $user->save();
        }

        return $user;
    }

    private function kelas(string $courseCode, string $classCode, string $semester, ?User $asprak = null): KelasPraktikum
    {
        $course = MataKuliah::query()->where('kode', $courseCode)->firstOrFail();

        if ($courseCode === 'SD-204' && ! $course->is_active && ! KelasPraktikum::query()->whereBelongsTo($course, 'mataKuliah')->exists()) {
            $course->update(['is_active' => true]);
        }

        $class = KelasPraktikum::query()->firstOrCreate(
            ['mata_kuliah_id' => $course->id, 'kode' => $classCode, 'semester' => $semester, 'tahun_ajaran' => '2026/2027'],
            ['is_active' => true, 'bobot_tp' => 60, 'bobot_tr' => 20, 'bobot_kuis' => 20],
        );
        if ($class->wasRecentlyCreated && $asprak !== null) {
            $class->asisten()->attach($asprak);
        }

        return $class;
    }

    private function enroll(KelasPraktikum $class, User $student, EnrollmentStatus $status, User $admin): void
    {
        Enrollment::query()->firstOrCreate(
            ['kelas_praktikum_id' => $class->id, 'praktikan_id' => $student->id],
            [
                'status' => $status, 'requested_at' => now()->subDays(5),
                'reviewed_by' => $status === EnrollmentStatus::Pending ? null : $admin->id,
                'reviewed_at' => $status === EnrollmentStatus::Pending ? null : now()->subDays(4),
            ],
        );
    }

    private function task(KelasPraktikum $class, string $title, string $kind, string $type, string $description, int $daysUntilDeadline): TugasPraktikum
    {
        $task = TugasPraktikum::query()->firstOrNew(['kelas_praktikum_id' => $class->id, 'judul' => $title]);

        if (! $task->exists) {
            $task->deskripsi = $description;
            $task->jenis = $kind;
            $task->tipe_pengumpulan = $type;
            $task->tenggat_at = now()->addDays($daysUntilDeadline);
            $task->published_at = now()->subDay();
            $task->save();
        }

        return $task;
    }

    private function draftTask(KelasPraktikum $class): void
    {
        $task = TugasPraktikum::query()->firstOrNew(['kelas_praktikum_id' => $class->id, 'judul' => 'TP 2 - Deret Fibonacci']);

        if (! $task->exists) {
            $task->deskripsi = 'Cetak suku ke-N deret Fibonacci. Draft ini disiapkan untuk pertemuan berikutnya.';
            $task->jenis = 'TP';
            $task->tipe_pengumpulan = 'kode';
            $task->tenggat_at = now()->addDays(35);
            $task->save();
        }

        $this->cases($task, [
            ['stdin' => "7\n", 'expected_output' => '13', 'poin' => 40, 'is_sample' => true],
            ['stdin' => "10\n", 'expected_output' => '55', 'poin' => 60, 'is_sample' => false],
        ]);
    }

    /** @param list<array{stdin: string, expected_output: string, poin: int, is_sample: bool}> $cases */
    private function cases(TugasPraktikum $task, array $cases): void
    {
        foreach ($cases as $index => $case) {
            $task->testCases()->firstOrCreate(['urutan' => $index + 1], $case);
        }
    }

    private function material(KelasPraktikum $class, string $title, string $description, string $slug): void
    {
        $path = 'materi-praktikum/demo-'.$slug.'.pdf';

        if (! Storage::disk('local')->exists($path)) {
            Storage::disk('local')->put($path, $this->pdf($title, $description));
        }

        $material = MateriPraktikum::query()->firstOrNew(['kelas_praktikum_id' => $class->id, 'judul' => $title]);

        if (! $material->exists) {
            $material->deskripsi = $description;
            $material->file_path = $path;
            $material->published_at = now()->subDay();
            $material->save();
        }
    }

    /** @param list<array{pertanyaan: string, opsi: array<string, string>, kunci: string, poin: int}> $questions */
    private function quiz(KelasPraktikum $class, string $title, array $questions): Kuis
    {
        $quiz = Kuis::query()->firstOrCreate(
            ['kelas_praktikum_id' => $class->id, 'judul' => $title],
            [
                'deskripsi' => 'Kuis latihan untuk mengecek pemahaman materi pertemuan pertama.',
                'mulai_at' => now()->subDay(), 'selesai_at' => now()->addDays(30),
                'durasi_menit' => 20, 'max_attempts' => 2, 'published_at' => now()->subDay(),
            ],
        );

        foreach ($questions as $index => $question) {
            $quiz->soal()->firstOrCreate(['urutan' => $index + 1], $question);
        }

        return $quiz;
    }

    private function gradedFile(TugasPraktikum $task, User $student, User $asprak, int $attempt, int $grade, string $feedback): void
    {
        $path = 'submission-tugas/demo-'.$task->id.'-'.$student->nim.'-v'.$attempt.'.pdf';

        if (! Storage::disk('local')->exists($path)) {
            Storage::disk('local')->put($path, $this->pdf($task->judul, 'Laporan praktikum oleh '.$student->name.'. Versi '.$attempt.'.'));
        }

        SubmissionTugas::query()->firstOrCreate(
            ['tugas_praktikum_id' => $task->id, 'praktikan_id' => $student->id, 'attempt_number' => $attempt],
            [
                'file_path' => $path,
                'nilai' => $grade, 'feedback' => $feedback,
                'reviewed_by' => $asprak->id, 'reviewed_at' => now()->subHours(6),
            ],
        );
    }

    private function gradedQuiz(CompleteQuizAttempt $completeQuiz, Kuis $quiz, User $student, bool $allCorrect): void
    {
        if ($quiz->attempts()->where('praktikan_id', $student->id)->exists()) {
            return;
        }

        $attempt = $completeQuiz->start($student, $quiz);
        $answers = [];

        foreach ($quiz->soal as $index => $question) {
            $answers[(string) $question->id] = $allCorrect || $index !== 2 ? $question->kunci : 'D';
        }

        $completeQuiz->submit($student, $quiz, $attempt, $answers);
    }

    /**
     * [FITUR: DEMO] Antrekan penilaian Go atau C++ hanya ketika contoh pengumpulan pertama kali dibuat.
     */
    private function codeSubmission(TugasPraktikum $task, User $student, string $language, string $sourceCode): void
    {
        $submission = SubmissionTugas::query()->firstOrCreate(
            ['tugas_praktikum_id' => $task->id, 'praktikan_id' => $student->id, 'attempt_number' => 1],
            ['source_code' => $sourceCode, 'language' => $language, 'judge_status' => 'queued'],
        );

        if ($submission->wasRecentlyCreated) {
            JudgeAlgorithmSubmission::dispatch($submission->id)->onQueue('grading');
        }
    }

    private function pdf(string $title, string $description): string
    {
        $stream = "BT /F1 18 Tf 48 780 Td ({$title}) Tj 0 -32 Td /F1 11 Tf ({$description}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset)."\n";
        }

        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";
    }
}
