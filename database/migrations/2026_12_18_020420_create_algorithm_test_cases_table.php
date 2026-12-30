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
        // [FITUR: DATABASE] Definisi test case milik tugas. Urutan kasus harus unik dalam tugas yang sama.
        Schema::create('algorithm_test_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_praktikum_id')->constrained('tugas_praktikum')->cascadeOnDelete();
            $table->unsignedTinyInteger('urutan');
            $table->text('stdin');
            $table->text('expected_output');
            $table->unsignedTinyInteger('poin');
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
            $table->unique(['tugas_praktikum_id', 'urutan'], 'algorithm_case_task_order_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('algorithm_test_cases');
    }
};
