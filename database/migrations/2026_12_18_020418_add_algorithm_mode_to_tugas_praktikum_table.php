<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tugas_praktikum', function (Blueprint $table) {
            $table->string('tipe_pengumpulan', 20)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('tugas_praktikum')->where('tipe_pengumpulan', 'kode')->exists()) {
            throw new RuntimeException('Hapus atau konversi tugas kode sebelum rollback tipe pengumpulan.');
        }

        Schema::table('tugas_praktikum', function (Blueprint $table) {
            $table->enum('tipe_pengumpulan', ['repository', 'berkas'])->change();
        });
    }
};
