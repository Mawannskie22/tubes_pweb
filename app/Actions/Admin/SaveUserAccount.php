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
     * @param  array{name?: string, email?: string, nim?: ?string, role?: string, password?: string, is_active?: bool}  $attributes
     */
    public function handle(User $admin, array $attributes, ?User $user = null): void
    {
        try {
            DB::transaction(function () use ($admin, $attributes, $user): void {
                $activeAdminIds = User::query()
                    ->where('role', UserRole::Admin->value)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->pluck('id');

                abort_unless($activeAdminIds->containsStrict($admin->getKey()), 403);

                $account = $user === null ? new User : User::query()->lockForUpdate()->findOrFail($user->getKey());
                $account->forceFill($attributes);

                $removesAdminAccess = $activeAdminIds->containsStrict($account->getKey())
                    && ($account->role !== UserRole::Admin || ! $account->is_active);

                if ($removesAdminAccess && $activeAdminIds->count() === 1) {
                    throw ValidationException::withMessages(['account' => 'Setidaknya satu administrator harus tetap aktif.']);
                }

                if ($removesAdminAccess && $account->is($admin)) {
                    throw ValidationException::withMessages(['account' => 'Kamu tidak bisa mencabut akses administrator dari akun sendiri.']);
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
