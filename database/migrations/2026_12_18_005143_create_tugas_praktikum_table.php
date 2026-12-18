<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas_praktikum', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kelas_praktikum_id')->constrained('kelas_praktikum')->restrictOnDelete();
            $table->string('judul');
            $table->text('deskripsi');
            $table->enum('jenis', ['TP', 'TR']);
            $table->enum('tipe_pengumpulan', ['repository', 'berkas']);
            $table->dateTime('tenggat_at');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['kelas_praktikum_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas_praktikum');
    }
};
