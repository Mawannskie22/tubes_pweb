<?php

namespace App\Http\Controllers\Praktikan;

use App\Actions\SubmitTaskAttempt;
use App\Http\Controllers\Controller;
use App\Http\Requests\Praktikan\SaveSubmissionRequest;
use App\Models\SubmissionTugas;
use App\Models\TugasPraktikum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    /**
     * [FITUR: PENGUMPULAN] Kirim data tervalidasi ke SubmitTaskAttempt. Nilai kode baru tersedia setelah worker selesai.
     */
    public function store(SaveSubmissionRequest $request, TugasPraktikum $tugas, SubmitTaskAttempt $submit): RedirectResponse
    {
        $data = $request->validated();
        $submission = $submit->handle($request->user(), $tugas, $data['repository_url'] ?? null, $request->file('berkas'), $data['source_code'] ?? null, $data['language'] ?? null);

        $status = match (true) {
            $submission->nilai !== null => 'Pengumpulan berhasil dinilai.',
            $tugas->tipe_pengumpulan === 'kode' => 'Kode terkirim. Penilaian otomatis sedang diproses.',
            default => 'Pengumpulan berhasil dicatat.',
        };

        return redirect()->route('praktikan.tugas.show', $tugas)->with('status', $status);
    }

    public function download(Request $request, SubmissionTugas $submission): StreamedResponse
    {
        abort_unless($submission->praktikan_id === $request->user()->id && $submission->file_path !== null, 404);
        abort_unless(Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download($submission->file_path, 'submission-'.$submission->attempt_number.'.'.pathinfo($submission->file_path, PATHINFO_EXTENSION), ['Cache-Control' => 'private, no-store']);
    }

    /**
     * [FITUR: JUDGE0] Endpoint JSON ini hanya mengembalikan status pengujian milik pengirim.
     */
    public function status(Request $request, SubmissionTugas $submission): JsonResponse
    {
        abort_unless($submission->praktikan_id === $request->user()->id && $submission->judge_status !== null, 404);

        return response()->json(['status' => $submission->judge_status])->header('Cache-Control', 'private, no-store');
    }
}
