<?php

namespace App\Http\Controllers\Asprak;

use App\Actions\JudgeAlgorithmSubmission;
use App\Http\Controllers\Controller;
use App\Models\SubmissionTugas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AlgorithmReviewController extends Controller
{
    /**
     * [FITUR: JUDGE0] Asprak hanya dapat mengantrekan ulang kiriman berstatus error dari kelasnya.
     */
    public function store(Request $request, SubmissionTugas $submission): RedirectResponse
    {
        $submission = SubmissionTugas::query()->whereHas('tugas.kelasPraktikum', fn (Builder $query): Builder => $query->assignedToAsprak($request->user()))
            ->with('tugas')->findOrFail($submission->id);

        if ($submission->tugas->tipe_pengumpulan !== 'kode' || $submission->judge_status !== 'error') {
            throw ValidationException::withMessages(['submission' => 'Hanya penilaian kode yang gagal diproses yang dapat diulang.']);
        }

        JudgeAlgorithmSubmission::dispatch($submission->id)->onQueue('grading');

        return redirect()->route('asprak.antrean.show', $submission)->with('status', 'Penilaian otomatis dimasukkan ulang ke antrean.');
    }
}
