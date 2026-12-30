<?php

namespace App\Actions\Admin;

use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveKelasPraktikum
{
    /**
     * [FITUR: KELAS] Simpan kelas dan tangani benturan kode untuk mata kuliah dan periode yang sama.
     *
     * @param  array{mata_kuliah_id: int|string, kode: string, semester: string, tahun_ajaran: string, is_active: bool|int|string, bobot_tp: int|string, bobot_tr: int|string, bobot_kuis: int|string}  $data
     */
    public function handle(array $data, ?KelasPraktikum $kelas = null): KelasPraktikum
    {
        try {
            return DB::transaction(function () use ($data, $kelas): KelasPraktikum {
                $record = $kelas === null ? new KelasPraktikum : KelasPraktikum::query()->lockForUpdate()->findOrFail($kelas->getKey());

                $course = MataKuliah::query()->lockForUpdate()->find($data['mata_kuliah_id']);
                if ($course === null || (! $course->is_active && $record->mata_kuliah_id !== $course->id)) {
                    throw ValidationException::withMessages(['mata_kuliah_id' => 'Pilih mata kuliah yang aktif.']);
                }

                $record->fill($data)->save();

                return $record;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['kode' => 'Kode kelas ini sudah dipakai pada mata kuliah dan periode yang sama.']);
        }
    }
}
