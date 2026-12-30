<?php

namespace App\Actions\Superadmin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveAslabAccount
{
    /**
     * [FITUR: ASLAB] Simpan akun Aslab dan perubahan status aktif dari halaman Dosen Koordinator.
     *
     * @param  array{name?: string, email?: string, nim?: ?string, password?: string, is_active?: bool}  $attributes
     */
    public function handle(User $dosen, array $attributes, ?User $user = null): void
    {
        try {
            DB::transaction(function () use ($dosen, $attributes, $user): void {
                $activeDosen = User::query()->whereKey($dosen->getKey())
                    ->where('role', UserRole::SuperAdmin->value)->where('is_active', true)
                    ->lockForUpdate()->exists();

                abort_unless($activeDosen, 403);

                $activeAdminIds = User::query()->where('role', UserRole::Admin->value)
                    ->where('is_active', true)->orderBy('id')->lockForUpdate()->pluck('id');

                $account = $user === null ? new User : User::query()->lockForUpdate()->findOrFail($user->getKey());
                abort_if($account->exists && $account->role !== UserRole::Admin, 403);
                abort_if(isset($attributes['role']), 403);

                $account->forceFill($attributes);
                $account->role = UserRole::Admin;

                if ($activeAdminIds->containsStrict($account->getKey()) && ! $account->is_active && $activeAdminIds->count() === 1) {
                    throw ValidationException::withMessages(['account' => 'Setidaknya satu akun Aslab harus tetap aktif.']);
                }

                if ($account->isDirty('email')) {
                    $account->email_verified_at = null;
                }

                if (! $account->is_active) {
                    $account->remember_token = null;
                }

                $account->save();
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['account' => 'Email atau NIM sudah dipakai. Periksa isian dan coba lagi.']);
        }
    }
}
