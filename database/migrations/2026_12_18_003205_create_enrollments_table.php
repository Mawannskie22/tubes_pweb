<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // [FITUR: DATABASE] Simpan hubungan peserta dengan kelas beserta status pendaftaran.
        Schema::create('enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kelas_praktikum_id')->constrained('kelas_praktikum')->restrictOnDelete();
            $table->foreignId('praktikan_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->unsignedInteger('request_version')->default(1);
            $table->timestamp('requested_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['kelas_praktikum_id', 'praktikan_id']);
            $table->index(['status', 'requested_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
