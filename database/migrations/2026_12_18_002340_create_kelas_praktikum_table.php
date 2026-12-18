<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas_praktikum', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->restrictOnDelete();
            $table->string('kode', 20);
            $table->enum('semester', ['Ganjil', 'Genap']);
            $table->string('tahun_ajaran', 9);
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('bobot_tp');
            $table->unsignedTinyInteger('bobot_tr');
            $table->unsignedTinyInteger('bobot_kuis');
            $table->timestamps();

            $table->unique(['mata_kuliah_id', 'tahun_ajaran', 'semester', 'kode'], 'kelas_praktikum_periode_kode_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas_praktikum');
    }
};
