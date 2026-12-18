<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            LocalAdminSeeder::class,
            MataKuliahSeeder::class,
        ]);

        if (app()->environment('local') && config('demo.password')) {
            $this->call(DemoSeeder::class);
        }
    }
}
