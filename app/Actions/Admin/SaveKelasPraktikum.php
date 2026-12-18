<?php

namespace App\Actions\Admin;

use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveKelasPraktikum
{
    /**
     * @param  array{mata_kuliah_id: int|string, kode: string, semester: string, tahun_ajaran: string, is_active: bool|int|string, asisten_ids?: list<int|string>, bobot_tp: int|string, bobot_tr: int|string, bobot_kuis: int|string}  $data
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

                $selectedAssistantIds = array_map('intval', $data['asisten_ids'] ?? []);
                $assignedAssistantIds = $record->exists ? $record->asisten()->pluck('users.id')->all() : [];
                $newAssistantIds = array_diff($selectedAssistantIds, $assignedAssistantIds);

                if ($newAssistantIds !== []) {
                    $available = User::query()->activeAsprak()->whereIn('id', $newAssistantIds)->orderBy('id')->lockForUpdate()->pluck('id');

                    if ($available->count() !== count($newAssistantIds)) {
                        throw ValidationException::withMessages(['asisten_ids' => 'Asisten baru harus berasal dari akun Asprak yang aktif.']);
                    }
                }

                $record->fill(Arr::except($data, ['asisten_ids']))->save();
                $record->asisten()->sync($selectedAssistantIds);

                return $record;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['kode' => 'Kode kelas ini sudah dipakai pada mata kuliah dan periode yang sama.']);
        }
    }
}
