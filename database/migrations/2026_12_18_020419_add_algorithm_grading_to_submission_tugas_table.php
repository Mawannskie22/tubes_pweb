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
        // [FITUR: DATABASE] Tambahkan kode, bahasa, status penilaian dan hasil per test case ke pengumpulan.
        Schema::table('submission_tugas', function (Blueprint $table) {
            $table->mediumText('source_code')->nullable();
            $table->string('language', 20)->nullable();
            $table->string('judge_status', 20)->nullable();
            $table->json('judge_results')->nullable();
            $table->string('judge_error', 500)->nullable();
            $table->timestamp('judge_finished_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('submission_tugas', function (Blueprint $table) {
            $table->dropColumn(['source_code', 'language', 'judge_status', 'judge_results', 'judge_error', 'judge_finished_at']);
        });
    }
};
