<?php

namespace App\Actions;

use App\Models\SubmissionTugas;
use App\Models\TugasPraktikum;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SubmitTaskAttempt
{
    /**
     * [FITUR: PENGUMPULAN] Periksa keanggotaan, tenggat dan batas tiga percobaan sebelum menyimpan kiriman dalam transaksi.
     */
    public function handle(User $praktikan, TugasPraktikum $task, ?string $repositoryUrl, ?UploadedFile $file, ?string $sourceCode = null, ?string $language = null): SubmissionTugas
    {
        $path = null;

        try {
            $submission = DB::transaction(function () use ($praktikan, $task, $repositoryUrl, $file, $sourceCode, $language, &$path): SubmissionTugas {
                $task = TugasPraktikum::query()->published()->lockForUpdate()->findOrFail($task->id);
                abort_unless($task->kelasPraktikum()->enrolledByPraktikan($praktikan)->exists(), 404);

                if (now()->greaterThan($task->tenggat_at)) {
                    throw ValidationException::withMessages(['submission' => 'Tenggat tugas sudah lewat.']);
                }

                $lastAttempt = SubmissionTugas::query()->where('tugas_praktikum_id', $task->id)
                    ->where('praktikan_id', $praktikan->id)->max('attempt_number') ?? 0;

                if ($lastAttempt >= 3) {
                    throw ValidationException::withMessages(['submission' => 'Batas 3 pengumpulan sudah tercapai.']);
                }

                if ($task->tipe_pengumpulan === 'repository' && $repositoryUrl === null) {
                    throw ValidationException::withMessages(['repository_url' => 'Tautan repository wajib diisi.']);
                }

                if ($task->tipe_pengumpulan === 'berkas' && $file === null) {
                    throw ValidationException::withMessages(['berkas' => 'Berkas wajib diunggah.']);
                }

                if ($task->tipe_pengumpulan === 'kode' && ($sourceCode === null || $language === null)) {
                    throw ValidationException::withMessages(['source_code' => 'Kode dan bahasa pemrograman wajib diisi.']);
                }

                if ($task->tipe_pengumpulan === 'kode' && $language !== $task->programmingLanguage()) {
                    throw ValidationException::withMessages(['language' => 'Bahasa pemrograman tidak sesuai dengan mata kuliah.']);
                }

                $feedback = null;

                if ($task->tipe_pengumpulan === 'berkas') {
                    $feedback = DemoTaskGrading::reportFeedback($task, $file);
                    $path = $file->store('submission-tugas/'.$task->id, 'local');
                }

                return SubmissionTugas::query()->create([
                    'tugas_praktikum_id' => $task->id, 'praktikan_id' => $praktikan->id,
                    'attempt_number' => $lastAttempt + 1,
                    'repository_url' => $task->tipe_pengumpulan === 'repository' ? $repositoryUrl : null,
                    'file_path' => $path,
                    'source_code' => $task->tipe_pengumpulan === 'kode' ? $sourceCode : null,
                    'language' => $task->tipe_pengumpulan === 'kode' ? $language : null,
                    'judge_status' => $task->tipe_pengumpulan === 'kode' ? 'queued' : null,
                    'nilai' => $feedback === null ? null : 100,
                    'feedback' => $feedback,
                    'reviewed_at' => $feedback === null ? null : now(),
                ]);
            }, attempts: 3);

            // [FITUR: JUDGE0] Setelah transaksi selesai, kirim ID pengumpulan kode ke antrean grading.
            if ($submission->judge_status === 'queued') {
                try {
                    if (DemoTaskGrading::matchesCode($task, $submission->source_code)) {
                        JudgeAlgorithmSubmission::dispatchSync($submission->id);
                        $submission->refresh();
                    } else {
                        JudgeAlgorithmSubmission::dispatch($submission->id)->onQueue('grading');
                    }
                } catch (Throwable $exception) {
                    $submission->update(['judge_status' => 'error', 'judge_error' => 'Penilaian otomatis belum dapat dimulai. Minta Asprak menjalankan ulang.']);
                    Log::warning('Antrean penilaian algoritma gagal', ['submission_id' => $submission->id, 'exception' => $exception]);
                }
            }

            return $submission;
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }
    }
}
