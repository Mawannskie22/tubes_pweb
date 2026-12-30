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
        // [FITUR: DATABASE] Simpan batas waktu, jawaban dan nilai tiap percobaan kuis.
        Schema::create('attempt_kuis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kuis_id')->constrained('kuis')->cascadeOnDelete();
            $table->foreignId('praktikan_id')->constrained('users');
            $table->unsignedTinyInteger('attempt_number');
            $table->dateTime('started_at');
            $table->dateTime('expires_at');
            $table->dateTime('submitted_at')->nullable();
            $table->json('answers')->nullable();
            $table->unsignedTinyInteger('nilai')->nullable();
            $table->timestamps();
            $table->unique(['kuis_id', 'praktikan_id', 'attempt_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attempt_kuis');
    }
};
