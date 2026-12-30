<?php

namespace App\Actions\Admin;

use App\Actions\ManageEnrollment;
use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApplyEnrollmentImport
{
    public function __construct(private ManageEnrollment $enrollments) {}

    /**
     * [FITUR: IMPOR CSV] Periksa kembali data pratinjau dan daftarkan peserta dalam satu transaksi agar impor tidak parsial.
     *
     * @param  list<array{line: int, fields: array<string, string>, class_id: int, student_id: int}>  $rows
     */
    public function handle(array $rows, User $admin): void
    {
        usort($rows, static fn (array $left, array $right): int => [$left['class_id'], $left['student_id']]
            <=> [$right['class_id'], $right['student_id']]);

        DB::transaction(function () use ($rows, $admin): void {
            foreach ($rows as $row) {
                try {
                    $this->ensureUnchanged($row);

                    $this->enrollments->register($row['class_id'], $row['student_id'], $admin);
                } catch (ValidationException $exception) {
                    $message = Arr::flatten($exception->errors())[0];
                    throw ValidationException::withMessages([
                        'import' => 'Baris '.$row['line'].': '.$message.' Impor dibatalkan. Unggah CSV untuk membuat pratinjau baru.',
                    ]);
                }
            }
        }, attempts: 3);
    }

    /** @param array{fields: array<string, string>, class_id: int, student_id: int} $row */
    private function ensureUnchanged(array $row): void
    {
        $fields = $row['fields'];
        $kelas = KelasPraktikum::query()->lockForUpdate()->find($row['class_id']);
        $course = $kelas === null ? null : MataKuliah::query()->lockForUpdate()->find($kelas->mata_kuliah_id);
        $student = User::query()->lockForUpdate()->find($row['student_id']);

        if ($kelas === null || $course === null || $student === null
            || Str::upper($course->kode) !== $fields['kode_mata_kuliah']
            || Str::upper($kelas->kode) !== $fields['kode_kelas']
            || $kelas->semester !== $fields['semester']
            || $kelas->tahun_ajaran !== $fields['tahun_ajaran']
            || Str::lower($student->email) !== $fields['email']) {
            throw ValidationException::withMessages(['import' => 'Data praktikan atau kelas berubah sejak pratinjau dibuat.']);
        }
    }
}
