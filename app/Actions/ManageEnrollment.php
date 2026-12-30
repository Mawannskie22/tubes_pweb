<?php

namespace App\Actions;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageEnrollment
{
    /**
     * [FITUR: ENROLLMENT] Pendaftaran oleh Admin langsung disetujui. Pengajuan mandiri Praktikan masuk dengan status Pending.
     */
    public function register(int $classId, int $studentId, ?User $admin = null): void
    {
        try {
            DB::transaction(function () use ($classId, $studentId, $admin): void {
                $kelas = KelasPraktikum::query()->lockForUpdate()->find($classId);
                $this->ensureEligible($kelas, $studentId);

                $enrollment = Enrollment::query()
                    ->where('kelas_praktikum_id', $classId)
                    ->where('praktikan_id', $studentId)
                    ->lockForUpdate()
                    ->first();

                if ($enrollment?->status === EnrollmentStatus::Approved) {
                    throw ValidationException::withMessages(['kelas_praktikum_id' => 'Praktikan sudah terdaftar di kelas ini.']);
                }

                if ($enrollment?->status === EnrollmentStatus::Pending) {
                    throw ValidationException::withMessages(['kelas_praktikum_id' => 'Permintaan untuk kelas ini masih menunggu keputusan admin.']);
                }

                $record = $enrollment ?? new Enrollment(['kelas_praktikum_id' => $classId, 'praktikan_id' => $studentId]);
                if ($enrollment !== null) {
                    $record->request_version++;
                }

                $record->fill([
                    'status' => $admin ? EnrollmentStatus::Approved : EnrollmentStatus::Pending,
                    'requested_at' => $admin ? null : now(),
                    'reviewed_by' => $admin?->id,
                    'reviewed_at' => $admin ? now() : null,
                ])->save();
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['kelas_praktikum_id' => 'Pendaftaran untuk kelas ini sudah tercatat.']);
        }
    }

    /**
     * [FITUR: ENROLLMENT] Periksa versi dan status permintaan agar keputusan lama tidak menimpa pengajuan baru.
     */
    public function review(Enrollment $enrollment, User $admin, int $requestVersion, bool $approve): void
    {
        DB::transaction(function () use ($enrollment, $admin, $requestVersion, $approve): void {
            $kelas = KelasPraktikum::query()->lockForUpdate()->findOrFail($enrollment->kelas_praktikum_id);
            $record = Enrollment::query()->lockForUpdate()->findOrFail($enrollment->id);

            if ($record->status !== EnrollmentStatus::Pending) {
                throw ValidationException::withMessages(['status' => 'Permintaan ini sudah ditinjau.']);
            }

            if ($record->request_version !== $requestVersion) {
                throw ValidationException::withMessages(['status' => 'Praktikan mengajukan permintaan baru. Tinjau kembali sebelum memutuskan.']);
            }

            if ($approve) {
                $this->ensureEligible($kelas, $record->praktikan_id);
            }

            $record->update([
                'status' => $approve ? EnrollmentStatus::Approved : EnrollmentStatus::Rejected,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
        }, attempts: 3);
    }

    private function ensureEligible(?KelasPraktikum $kelas, int $studentId): void
    {
        if ($kelas === null || ! $kelas->is_active) {
            throw ValidationException::withMessages(['kelas_praktikum_id' => 'Pilih kelas praktikum yang masih aktif.']);
        }

        $course = MataKuliah::query()->lockForUpdate()->findOrFail($kelas->mata_kuliah_id);
        if (! $course->is_active) {
            throw ValidationException::withMessages(['kelas_praktikum_id' => 'Mata kuliah untuk kelas ini sudah tidak aktif.']);
        }

        if (User::query()->activePraktikan()->lockForUpdate()->find($studentId, ['id']) === null) {
            throw ValidationException::withMessages(['praktikan_id' => 'Pilih praktikan yang akunnya aktif.']);
        }
    }
}
