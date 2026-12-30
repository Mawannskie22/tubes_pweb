<?php

namespace App\Http\Controllers\Asprak;

use App\Http\Controllers\Controller;
use App\Models\SubmissionTugas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $submissions = $this->assigned($request)->with(['tugas.kelasPraktikum.mataKuliah', 'praktikan'])
            ->orderByRaw('reviewed_at IS NOT NULL')->orderBy('created_at')->orderBy('id')->paginate(15);

        return view('lms.asprak.submission.index', compact('submissions'));
    }

    public function show(Request $request, SubmissionTugas $submission): View
    {
        $submission = $this->assigned($request)->with(['tugas.kelasPraktikum.mataKuliah', 'praktikan'])->findOrFail($submission->id);

        return view('lms.asprak.submission.show', compact('submission'));
    }

    /**
     * [FITUR: NILAI MANUAL] Tunggu proses otomatis selesai. Simpan nilai 0–100, umpan balik, identitas penilai dan waktu pemeriksaan.
     */
    public function update(Request $request, SubmissionTugas $submission): RedirectResponse
    {
        $submission = $this->assigned($request)->findOrFail($submission->id);
        $submission->load('tugas');

        if ($submission->tugas->tipe_pengumpulan === 'kode' && in_array($submission->judge_status, ['queued', 'running'], true)) {
            throw ValidationException::withMessages(['nilai' => 'Tunggu penilaian otomatis selesai sebelum memberi nilai manual.']);
        }

        $data = $request->validate([
            'nilai' => ['required', 'integer', 'between:0,100'],
            'feedback' => ['required', 'string', 'max:5000'],
        ], ['nilai' => 'Isi nilai dari 0 sampai 100.', 'feedback' => 'Umpan balik wajib diisi.']);

        $submission->update([
            ...$data, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
            'judge_status' => $submission->tugas->tipe_pengumpulan === 'kode' ? 'completed' : null,
            'judge_error' => null,
        ]);

        return redirect()->route('asprak.antrean.show', $submission)->with('status', 'Nilai dan umpan balik tersimpan.');
    }

    public function download(Request $request, SubmissionTugas $submission): StreamedResponse
    {
        $submission = $this->assigned($request)->findOrFail($submission->id);
        abort_unless($submission->file_path !== null && Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download($submission->file_path, 'submission-'.$submission->id.'.'.pathinfo($submission->file_path, PATHINFO_EXTENSION), ['Cache-Control' => 'private, no-store']);
    }

    /** @return Builder<SubmissionTugas> */
    private function assigned(Request $request): Builder
    {
        return SubmissionTugas::query()->whereHas('tugas.kelasPraktikum', fn (Builder $query): Builder => $query->assignedToAsprak($request->user()));
    }
}
