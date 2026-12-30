<?php

namespace App\Actions\Superadmin;

use App\Enums\UserRole;
use App\Models\KelasPraktikum;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SavePenugasanAsprak
{
    /**
     * [FITUR: PENUGASAN] Periksa Asprak aktif lalu gunakan sync agar relasi pengajar kelas sama dengan pilihan terakhir.
     *
     * @param  list<int|string>  $assistantIds
     */
    public function handle(User $dosen, KelasPraktikum $kelas, array $assistantIds): void
    {
        DB::transaction(function () use ($dosen, $kelas, $assistantIds): void {
            $activeDosen = User::query()->whereKey($dosen->getKey())
                ->where('role', UserRole::SuperAdmin->value)->where('is_active', true)
                ->lockForUpdate()->exists();

            abort_unless($activeDosen, 403);

            $class = KelasPraktikum::query()->lockForUpdate()->findOrFail($kelas->getKey());
            $selectedIds = array_values(array_unique(array_map('intval', $assistantIds)));

            if ($selectedIds !== []) {
                $activeAssistantIds = User::query()->activeAsprak()->whereIn('id', $selectedIds)
                    ->orderBy('id')->lockForUpdate()->pluck('id');

                if ($activeAssistantIds->count() !== count($selectedIds)) {
                    throw ValidationException::withMessages(['asisten_ids' => 'Pilih hanya akun Asprak yang aktif.']);
                }
            }

            $class->asisten()->sync($selectedIds);
        }, attempts: 3);
    }
}
