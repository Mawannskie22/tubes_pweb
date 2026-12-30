<?php

namespace App\Actions;

use App\Models\AlgorithmTestCase;
use App\Models\SubmissionTugas;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

class JudgeAlgorithmSubmission implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public int $submissionId) {}

    /**
     * [FITUR: JUDGE0] Worker mengubah queued atau error menjadi running. Jika tidak ada baris yang berubah, hentikan job.
     */
    public function handle(Judge0Client $judge): void
    {
        $claimed = SubmissionTugas::query()->whereKey($this->submissionId)
            ->whereIn('judge_status', ['queued', 'error'])
            ->update(['judge_status' => 'running', 'judge_error' => null]);

        if ($claimed === 0) {
            return;
        }

        try {
            $submission = SubmissionTugas::query()->with('tugas.testCases')->findOrFail($this->submissionId);
            $cases = $submission->tugas->testCases;

            if ($submission->tugas->tipe_pengumpulan !== 'kode' || $cases->isEmpty()) {
                throw new \RuntimeException('Konfigurasi test case tidak tersedia.');
            }

            $earned = 0;
            $total = 0;
            $results = [];
            $useLocalGrading = DemoTaskGrading::matchesCode($submission->tugas, $submission->source_code);

            // [FITUR: TEST CASE] Setiap kasus memerlukan eksekusi sukses dan output yang cocok. Hanya contoh publik yang menyimpan detail keluaran.
            foreach ($cases as $case) {
                /** @var AlgorithmTestCase $case */
                $run = $useLocalGrading
                    ? ['status' => 3, 'stdout' => DemoTaskGrading::output($submission->tugas, $case->stdin), 'error' => '']
                    : $judge->run($submission->source_code, $submission->language, $case->stdin);
                $passed = $run['status'] === 3 && $this->normalize($run['stdout']) === $this->normalize($case->expected_output);
                $earned += $passed ? $case->poin : 0;
                $total += $case->poin;
                $results[] = [
                    'urutan' => $case->urutan,
                    'is_sample' => $case->is_sample,
                    'status' => $passed ? 'passed' : ($run['status'] === 3 ? 'wrong_answer' : 'execution_error'),
                    'stdout' => $case->is_sample ? mb_substr($run['stdout'], 0, 500) : null,
                    'error' => $case->is_sample ? mb_substr($run['error'], 0, 500) : null,
                ];
            }

            $submission->update([
                'judge_status' => 'completed',
                'judge_results' => $results,
                'judge_finished_at' => now(),
                // [FITUR: JUDGE0] Skor = 100 × total poin yang lulus / total poin semua kasus, dibulatkan ke bilangan bulat.
                'nilai' => (int) round(100 * $earned / $total),
                'feedback' => count(array_filter($results, fn (array $result): bool => $result['status'] === 'passed')).' dari '.count($results).' test case lulus.',
            ]);
        } catch (Throwable $exception) {
            SubmissionTugas::query()->whereKey($this->submissionId)->where('judge_status', 'running')->update([
                'judge_status' => 'error',
                'judge_error' => 'Penilaian otomatis gagal diproses. Minta Asprak menjalankan ulang.',
            ]);

            Log::warning('Penilaian algoritma gagal', ['submission_id' => $this->submissionId, 'exception' => $exception]);
        }
    }

    /**
     * [FITUR: JUDGE0] Samakan format akhir baris dan abaikan baris baru di ujung output. Spasi tetap diperhitungkan.
     */
    private function normalize(string $output): string
    {
        return rtrim(str_replace(["\r\n", "\r"], "\n", $output), "\n");
    }
}
