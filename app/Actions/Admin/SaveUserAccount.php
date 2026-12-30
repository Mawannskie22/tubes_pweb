<?php

namespace App\Actions\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveUserAccount
{
    /**
     * [FITUR: PENGGUNA] Simpan data akun dari formulir tambah atau edit pengguna Admin.
     *
     * @param  array{name?: string, email?: string, nim?: ?string, role?: string, password?: string, is_active?: bool}  $attributes
     */
    public function handle(User $admin, array $attributes, ?User $user = null): void
    {
        try {
            DB::transaction(function () use ($admin, $attributes, $user): void {
                $activeAdmin = User::query()->whereKey($admin->getKey())
                    ->where('role', UserRole::Admin->value)->where('is_active', true)
                    ->lockForUpdate()->exists();

                abort_unless($activeAdmin, 403);

                $account = $user === null ? new User : User::query()->lockForUpdate()->findOrFail($user->getKey());
                abort_if($account->exists && ! in_array($account->role, [UserRole::Asprak, UserRole::Praktikan], true), 403);
                abort_if(isset($attributes['role']) && ! in_array($attributes['role'], [UserRole::Asprak->value, UserRole::Praktikan->value], true), 403);
                $account->forceFill($attributes);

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
