<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // [FITUR: DATABASE] Setiap pengumpulan tugas dicatat sebagai percobaan milik satu Praktikan.
        Schema::create('submission_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_praktikum_id')->constrained('tugas_praktikum')->cascadeOnDelete();
            $table->foreignId('praktikan_id')->constrained('users');
            $table->unsignedTinyInteger('attempt_number');
            $table->string('repository_url', 2048)->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedTinyInteger('nilai')->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['tugas_praktikum_id', 'praktikan_id', 'attempt_number'], 'submission_task_student_attempt_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submission_tugas');
    }
};
