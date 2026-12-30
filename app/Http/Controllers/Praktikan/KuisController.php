<?php

namespace App\Http\Controllers\Praktikan;

use App\Actions\CompleteQuizAttempt;
use App\Http\Controllers\Controller;
use App\Models\AttemptKuis;
use App\Models\Kuis;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KuisController extends Controller
{
    public function index(Request $request): View
    {
        $quizzes = $this->visible($request->user())->with(['kelasPraktikum.mataKuliah', 'attempts' => fn ($query) => $query->where('praktikan_id', $request->user()->id)->orderBy('attempt_number')])
            ->orderBy('mulai_at')->orderBy('id')->paginate(15);

        return view('lms.praktikan.kuis.index', compact('quizzes'));
    }

    public function start(Request $request, Kuis $kuis, CompleteQuizAttempt $complete): RedirectResponse
    {
        $quiz = $this->visible($request->user())->findOrFail($kuis->id);
        $attempt = $complete->start($request->user(), $quiz);

        return redirect()->route('praktikan.kuis.attempt.show', [$quiz, $attempt]);
    }

    public function show(Request $request, Kuis $kuis, AttemptKuis $attempt, CompleteQuizAttempt $complete): View|RedirectResponse
    {
        $quiz = $this->visible($request->user())->with(['soal', 'kelasPraktikum.mataKuliah'])->findOrFail($kuis->id);
        $attempt = $quiz->attempts()->where('praktikan_id', $request->user()->id)->findOrFail($attempt->id);

        if ($attempt->submitted_at !== null || now()->greaterThanOrEqualTo($attempt->expires_at)) {
            $complete->finalizeExpired($request->user(), $quiz);

            return redirect()->route('praktikan.kuis.results', $quiz);
        }

        return view('lms.praktikan.kuis.attempt', compact('quiz', 'attempt'));
    }

    /**
     * [FITUR: NILAI KUIS] Validasi jawaban dari formulir, lalu serahkan pemeriksaan kunci dan poin ke CompleteQuizAttempt.
     */
    public function submit(Request $request, Kuis $kuis, AttemptKuis $attempt, CompleteQuizAttempt $complete): RedirectResponse
    {
        $quiz = $this->visible($request->user())->findOrFail($kuis->id);
        $attempt = $quiz->attempts()->where('praktikan_id', $request->user()->id)->findOrFail($attempt->id);
        $data = $request->validate(['answers' => ['nullable', 'array'], 'answers.*' => ['required', 'in:A,B,C,D']]);
        $complete->submit($request->user(), $quiz, $attempt, $data['answers'] ?? []);

        return redirect()->route('praktikan.kuis.results', $quiz)->with('status', $attempt->fresh()->nilai === 0 && now()->greaterThanOrEqualTo($attempt->expires_at) ? 'Waktu habis. Percobaan bernilai 0.' : 'Jawaban kuis tersimpan.');
    }

    public function results(Request $request, Kuis $kuis, CompleteQuizAttempt $complete): View
    {
        $this->visible($request->user())->findOrFail($kuis->id);
        $complete->finalizeExpired($request->user(), $kuis);
        $quiz = $this->visible($request->user())->with(['kelasPraktikum.mataKuliah', 'attempts' => fn ($query) => $query->where('praktikan_id', $request->user()->id)->orderBy('attempt_number')])->findOrFail($kuis->id);

        return view('lms.praktikan.kuis.results', compact('quiz'));
    }

    /** @return Builder<Kuis> */
    private function visible(User $praktikan): Builder
    {
        return Kuis::query()->published()->whereHas('kelasPraktikum', fn (Builder $query): Builder => $query->enrolledByPraktikan($praktikan));
    }
}
