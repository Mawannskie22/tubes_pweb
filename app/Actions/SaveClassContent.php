<?php

namespace App\Actions;

use App\Models\KelasPraktikum;
use App\Models\MateriPraktikum;
use App\Models\TugasPraktikum;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveClassContent
{
    /**
     * [FITUR: TUGAS] Simpan tugas dan tenggat dalam UTC. Tugas kode yang sudah terbit dikunci agar aturan penilaian tetap sama.
     *
     * @param  array{judul: string, deskripsi: string, jenis: string, tipe_pengumpulan: string, tenggat: string, test_cases?: array<int, array<string, mixed>>}  $data
     */
    public function tugas(User $asprak, int $classId, array $data, bool $publish, ?TugasPraktikum $tugas = null): void
    {
        DB::transaction(function () use ($asprak, $classId, $data, $publish, $tugas): void {
            $kelas = $this->lockAssignedClass($asprak, $classId);

            if ($data['tipe_pengumpulan'] === 'kode' && config('judge0.course_languages.'.$kelas->mataKuliah->kode) === null) {
                throw ValidationException::withMessages(['tipe_pengumpulan' => 'Mode kode hanya tersedia untuk Algoritma Pemrograman dan Struktur Data.']);
            }
            $record = $tugas === null
                ? new TugasPraktikum(['kelas_praktikum_id' => $classId])
                : TugasPraktikum::query()->where('kelas_praktikum_id', $classId)->lockForUpdate()->findOrFail($tugas->id);

            if ($record->exists && $record->tipe_pengumpulan === 'kode' && $record->published_at !== null) {
                throw ValidationException::withMessages(['tugas' => 'Tugas kode terbit tidak dapat diubah agar hasil penilaian tetap konsisten.']);
            }

            if ($record->exists && $record->tipe_pengumpulan !== $data['tipe_pengumpulan'] && $record->submissions()->exists()) {
                throw ValidationException::withMessages(['tipe_pengumpulan' => 'Tipe pengumpulan tidak dapat diganti setelah ada submission.']);
            }

            // [FITUR: TEST CASE] Tugas kode harus punya setidaknya satu pengujian tersembunyi saat diterbitkan.
            if ($data['tipe_pengumpulan'] === 'kode' && $publish && ! collect($data['test_cases'])->contains(fn (array $case): bool => ! (bool) $case['is_sample'])) {
                throw ValidationException::withMessages(['test_cases' => 'Sediakan minimal satu test case tersembunyi sebelum menerbitkan tugas.']);
            }

            $record->fill(Arr::only($data, ['judul', 'deskripsi', 'jenis', 'tipe_pengumpulan']));
            $record->tenggat_at = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['tenggat'], TugasPraktikum::DEADLINE_TIMEZONE)->utc();
            $record->published_at = $publish ? ($record->published_at ?? now()) : null;
            $record->save();

            $record->testCases()->delete();

            if ($data['tipe_pengumpulan'] === 'kode') {
                foreach (array_values($data['test_cases']) as $index => $case) {
                    $record->testCases()->create([
                        'urutan' => $index + 1,
                        'stdin' => $case['stdin'] ?? '',
                        'expected_output' => $case['expected_output'] ?? '',
                        'poin' => $case['poin'],
                        'is_sample' => (bool) $case['is_sample'],
                    ]);
                }
            }
        }, attempts: 3);
    }

    /**
     * [FITUR: MATERI] Simpan metadata dan kelola penggantian berkas materi saat Asprak mengeditnya.
     *
     * @param  array{judul: string, deskripsi?: ?string}  $data
     */
    public function materi(User $asprak, int $classId, array $data, bool $publish, ?UploadedFile $file, ?MateriPraktikum $materi = null): void
    {
        $newPath = $file?->store('materi-praktikum', 'local');

        if ($newPath === false) {
            throw ValidationException::withMessages(['file' => 'PDF gagal disimpan. Coba unggah kembali.']);
        }

        try {
            $oldPath = DB::transaction(function () use ($asprak, $classId, $data, $publish, $newPath, $materi): ?string {
                $this->lockAssignedClass($asprak, $classId);
                $record = $materi === null
                    ? new MateriPraktikum(['kelas_praktikum_id' => $classId])
                    : MateriPraktikum::query()->where('kelas_praktikum_id', $classId)->lockForUpdate()->findOrFail($materi->id);

                $oldPath = $record->file_path;
                $record->fill(Arr::only($data, ['judul', 'deskripsi']));
                $record->file_path = $newPath ?? $oldPath;
                $record->published_at = $publish ? ($record->published_at ?? now()) : null;
                $record->save();

                return $oldPath;
            }, attempts: 3);
        } catch (Throwable $error) {
            if ($newPath !== null) {
                Storage::disk('local')->delete($newPath);
            }

            throw $error;
        }

        if ($newPath !== null && $oldPath !== null && ! MateriPraktikum::query()->where('file_path', $oldPath)->exists()) {
            Storage::disk('local')->delete($oldPath);
        }
    }

    private function lockAssignedClass(User $asprak, int $classId): KelasPraktikum
    {
        $kelas = KelasPraktikum::query()->with('mataKuliah')->lockForUpdate()->findOrFail($classId);

        abort_unless($kelas->asisten()->whereKey($asprak->id)->exists(), 404);

        return $kelas;
    }
}
