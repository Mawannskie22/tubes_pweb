<?php

namespace App\Actions;

use App\Enums\EnrollmentStatus;
use App\Models\KelasPraktikum;
use App\Models\Kuis;
use App\Models\SubmissionTugas;
use App\Models\TugasPraktikum;
use App\Models\User;
use Illuminate\Support\Collection;

class BuildGradeReport
{
    /**
     * [FITUR: REKAP NILAI] Ambil nilai terbaik per tugas dan kuis. Parameter praktikan membatasi laporan ke satu peserta.
     *
     * @return array{kelas: KelasPraktikum, items: Collection<int, array<string, mixed>>, rows: Collection<int, array<string, mixed>>}
     */
    public function handle(KelasPraktikum $kelas, ?User $praktikan = null): array
    {
        $kelas->load('mataKuliah');
        $enrollments = $kelas->enrollments()->withStatus(EnrollmentStatus::Approved)
            ->when($praktikan, fn ($query) => $query->where('praktikan_id', $praktikan->id))
            ->with('praktikan')->get()->sortBy(fn ($enrollment): string => $enrollment->praktikan->nim ?? $enrollment->praktikan->name)->values();
        $studentIds = $enrollments->pluck('praktikan_id')->all();
        $tasks = TugasPraktikum::query()->published()->whereBelongsTo($kelas, 'kelasPraktikum')
            ->with(['submissions' => fn ($query) => $query->whereIn('praktikan_id', $studentIds)->whereNotNull('nilai')])
            ->orderBy('id')->get();
        $quizzes = Kuis::query()->published()->whereBelongsTo($kelas, 'kelasPraktikum')
            ->with(['attempts' => fn ($query) => $query->whereIn('praktikan_id', $studentIds)->whereNotNull('submitted_at')->whereNotNull('nilai')])
            ->orderBy('id')->get();

        $items = $tasks->map(fn (TugasPraktikum $task): array => [
            'key' => 'tugas-'.$task->id, 'kind' => $task->jenis, 'title' => $task->judul, 'record' => $task,
        ])->concat($quizzes->map(fn (Kuis $quiz): array => [
            'key' => 'kuis-'.$quiz->id, 'kind' => 'Kuis', 'title' => $quiz->judul, 'record' => $quiz,
        ]))->values();

        $rows = $enrollments->map(function ($enrollment) use ($items, $kelas): array {
            $scores = [];
            $feedback = [];

            foreach ($items as $item) {
                if ($item['record'] instanceof TugasPraktikum) {
                    /** @var ?SubmissionTugas $best */
                    $best = $item['record']->submissions->where('praktikan_id', $enrollment->praktikan_id)
                        ->sortByDesc(fn (SubmissionTugas $submission): int => $submission->nilai)->first();
                    $scores[$item['key']] = $best?->nilai;
                    $feedback[$item['key']] = $best?->feedback;
                } else {
                    $scores[$item['key']] = $item['record']->attempts->where('praktikan_id', $enrollment->praktikan_id)->max('nilai');
                    $feedback[$item['key']] = null;
                }
            }

            $categoryScores = [];
            $complete = true;
            // [FITUR: REKAP NILAI] Kalikan rata-rata tiap kategori dengan bobotnya. Nilai akhir menunggu semua kategori berbobot lengkap.
            $final = 0.0;

            foreach (['TP' => $kelas->bobot_tp, 'TR' => $kelas->bobot_tr, 'Kuis' => $kelas->bobot_kuis] as $kind => $weight) {
                $keys = $items->where('kind', $kind)->pluck('key');
                $values = $keys->map(fn (string $key): ?int => $scores[$key]);
                $categoryScores[$kind] = $keys->isNotEmpty() && $values->doesntContain(null) ? round($values->avg(), 2) : null;

                if ($weight > 0) {
                    if ($categoryScores[$kind] === null) {
                        $complete = false;
                    } else {
                        $final += $categoryScores[$kind] * $weight / 100;
                    }
                }
            }

            return [
                'praktikan' => $enrollment->praktikan, 'scores' => $scores, 'feedback' => $feedback,
                'categories' => $categoryScores, 'final' => $complete ? round($final, 2) : null,
            ];
        });

        return ['kelas' => $kelas, 'items' => $items, 'rows' => $rows];
    }
}
