<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class LocalAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $admin = User::firstOrNew(['email' => 'admin@kampus.ac.id']);

        if (! $admin->exists) {
            $admin->name = 'Admin Labor';
            $admin->password = 'password';
            $admin->email_verified_at = now();
        }

        $admin->role = UserRole::Admin;
        $admin->save();
    }
}
