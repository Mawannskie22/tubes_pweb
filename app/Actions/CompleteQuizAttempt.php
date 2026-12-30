<?php

namespace App\Actions;

use App\Models\AttemptKuis;
use App\Models\Kuis;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompleteQuizAttempt
{
    /**
     * [FITUR: KUIS] Lanjutkan percobaan yang masih aktif atau periksa jadwal dan kuota sebelum membuat percobaan baru.
     */
    public function start(User $praktikan, Kuis $kuis): AttemptKuis
    {
        return DB::transaction(function () use ($praktikan, $kuis): AttemptKuis {
            $kuis = Kuis::query()->published()->lockForUpdate()->findOrFail($kuis->id);
            $this->assertMember($praktikan, $kuis);
            $current = $kuis->attempts()->where('praktikan_id', $praktikan->id)->whereNull('submitted_at')->orderByDesc('attempt_number')->first();

            if ($current !== null && now()->lessThan($current->expires_at)) {
                return $current;
            }

            if ($current !== null) {
                $this->expire($current);
            }

            if (now()->lessThan($kuis->mulai_at) || now()->greaterThanOrEqualTo($kuis->selesai_at)) {
                if ($current !== null) {
                    return $current;
                }

                throw ValidationException::withMessages(['kuis' => 'Kuis belum dibuka atau sudah ditutup.']);
            }

            $lastNumber = $kuis->attempts()->where('praktikan_id', $praktikan->id)->max('attempt_number') ?? 0;

            if ($lastNumber >= $kuis->max_attempts) {
                if ($current !== null) {
                    return $current;
                }

                throw ValidationException::withMessages(['kuis' => 'Batas percobaan kuis sudah tercapai.']);
            }

            $expiresAt = now()->addMinutes($kuis->durasi_menit);

            return $kuis->attempts()->create([
                'praktikan_id' => $praktikan->id, 'attempt_number' => $lastNumber + 1,
                'started_at' => now(), 'expires_at' => $expiresAt->lessThan($kuis->selesai_at) ? $expiresAt : $kuis->selesai_at,
            ]);
        }, attempts: 3);
    }

    /**
     * [FITUR: NILAI KUIS] Periksa pemilik, tenggat dan ID soal. Bandingkan jawaban dengan kunci lalu hitung persentase poin benar.
     *
     * @param  array<string, string>  $answers
     */
    public function submit(User $praktikan, Kuis $kuis, AttemptKuis $attempt, array $answers): AttemptKuis
    {
        return DB::transaction(function () use ($praktikan, $kuis, $attempt, $answers): AttemptKuis {
            $kuis = Kuis::query()->published()->lockForUpdate()->findOrFail($kuis->id);
            $this->assertMember($praktikan, $kuis);
            $attempt = $kuis->attempts()->where('praktikan_id', $praktikan->id)->lockForUpdate()->findOrFail($attempt->id);

            if ($attempt->submitted_at !== null) {
                throw ValidationException::withMessages(['kuis' => 'Percobaan ini sudah dikirim.']);
            }

            if (now()->greaterThanOrEqualTo($attempt->expires_at) || now()->greaterThanOrEqualTo($kuis->selesai_at)) {
                $this->expire($attempt);

                return $attempt;
            }

            $questions = $kuis->soal;
            $allowedIds = $questions->pluck('id')->map(fn (int $id): string => (string) $id)->all();

            if (array_diff(array_keys($answers), $allowedIds) !== []) {
                throw ValidationException::withMessages(['answers' => 'Jawaban memuat soal yang tidak tersedia.']);
            }

            $earned = 0;
            $possible = 0;

            foreach ($questions as $question) {
                $possible += $question->poin;
                $earned += ($answers[(string) $question->id] ?? null) === $question->kunci ? $question->poin : 0;
            }

            $attempt->update(['answers' => $answers, 'nilai' => (int) round(100 * $earned / $possible), 'submitted_at' => now()]);

            return $attempt;
        }, attempts: 3);
    }

    public function finalizeExpired(User $praktikan, Kuis $kuis): void
    {
        DB::transaction(function () use ($praktikan, $kuis): void {
            $kuis = Kuis::query()->published()->lockForUpdate()->findOrFail($kuis->id);
            $this->assertMember($praktikan, $kuis);
            $kuis->attempts()->where('praktikan_id', $praktikan->id)->whereNull('submitted_at')
                ->where('expires_at', '<=', now())->lockForUpdate()->get()->each(fn (AttemptKuis $attempt) => $this->expire($attempt));
        }, attempts: 3);
    }

    private function assertMember(User $praktikan, Kuis $kuis): void
    {
        abort_unless($kuis->kelasPraktikum()->enrolledByPraktikan($praktikan)->exists(), 404);
    }

    /**
     * [FITUR: NILAI KUIS] Tutup percobaan yang kedaluwarsa dengan jawaban kosong dan nilai nol.
     */
    private function expire(AttemptKuis $attempt): void
    {
        $attempt->update(['answers' => [], 'nilai' => 0, 'submitted_at' => $attempt->expires_at]);
    }
}
