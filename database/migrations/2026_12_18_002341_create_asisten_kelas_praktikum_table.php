<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // [FITUR: DATABASE] Tabel penghubung untuk penugasan Asprak ke kelas praktikum.
        Schema::create('asisten_kelas_praktikum', function (Blueprint $table): void {
            $table->foreignId('kelas_praktikum_id')->constrained('kelas_praktikum')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();

            $table->primary(['kelas_praktikum_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asisten_kelas_praktikum');
    }
};
