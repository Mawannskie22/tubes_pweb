<?php

namespace App\Actions;

use App\Models\KelasPraktikum;
use App\Models\Kuis;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveQuiz
{
    /**
     * [FITUR: KUIS] Simpan pengaturan dan soal dalam transaksi. Kuis terkunci setelah terbit atau memiliki percobaan.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(User $asprak, array $data, ?Kuis $kuis = null): Kuis
    {
        return DB::transaction(function () use ($asprak, $data, $kuis): Kuis {
            $classId = $kuis?->kelas_praktikum_id ?? (int) $data['kelas_praktikum_id'];
            KelasPraktikum::query()->assignedToAsprak($asprak)->lockForUpdate()->findOrFail($classId);
            $record = $kuis === null ? new Kuis(['kelas_praktikum_id' => $classId]) : Kuis::query()->lockForUpdate()->findOrFail($kuis->id);

            if ($record->exists && ($record->published_at !== null || $record->attempts()->exists())) {
                throw ValidationException::withMessages(['kuis' => 'Kuis yang sudah terbit atau dikerjakan tidak dapat diubah.']);
            }

            $start = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['mulai'], Kuis::TIMEZONE)->utc();
            $end = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['selesai'], Kuis::TIMEZONE)->utc();

            if ($end->lessThanOrEqualTo($start)) {
                throw ValidationException::withMessages(['selesai' => 'Waktu selesai harus setelah waktu mulai.']);
            }

            $record->fill([
                'judul' => $data['judul'], 'deskripsi' => $data['deskripsi'] ?? null,
                'mulai_at' => $start, 'selesai_at' => $end,
                'durasi_menit' => $data['durasi_menit'], 'max_attempts' => $data['max_attempts'],
                'published_at' => (bool) $data['published'] ? now() : null,
            ]);
            $record->save();
            $record->soal()->delete();

            foreach (array_values($data['soal']) as $index => $question) {
                $record->soal()->create([
                    'urutan' => $index + 1, 'pertanyaan' => $question['pertanyaan'],
                    'opsi' => ['A' => $question['opsi']['A'], 'B' => $question['opsi']['B'], 'C' => $question['opsi']['C'], 'D' => $question['opsi']['D']],
                    'kunci' => $question['kunci'], 'poin' => $question['poin'],
                ]);
            }

            return $record;
        }, attempts: 3);
    }
}
