<?php

namespace App\Http\Controllers\Asprak;

use App\Actions\SaveQuiz;
use App\Http\Controllers\Controller;
use App\Http\Requests\Asprak\SaveKuisRequest;
use App\Models\KelasPraktikum;
use App\Models\Kuis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KuisController extends Controller
{
    public function index(Request $request): View
    {
        $quizzes = $this->assigned($request)->with('kelasPraktikum.mataKuliah')->withCount('soal')
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(15);

        return view('lms.asprak.kuis.index', compact('quizzes'));
    }

    public function create(Request $request): View
    {
        $classes = KelasPraktikum::query()->assignedToAsprak($request->user())->with('mataKuliah')->orderBy('kode')->get();

        return view('lms.asprak.kuis.form', ['quiz' => null, 'classes' => $classes]);
    }

    public function store(SaveKuisRequest $request, SaveQuiz $save): RedirectResponse
    {
        $save->handle($request->user(), $request->validated());

        return redirect()->route('asprak.kuis.index')->with('status', 'Kuis berhasil disimpan.');
    }

    public function edit(Request $request, Kuis $kuis): View
    {
        $quiz = $this->assigned($request)->with('soal')->findOrFail($kuis->id);
        abort_if($quiz->published_at !== null || $quiz->attempts()->exists(), 404);
        $classes = KelasPraktikum::query()->whereKey($quiz->kelas_praktikum_id)->with('mataKuliah')->get();

        return view('lms.asprak.kuis.form', compact('quiz', 'classes'));
    }

    public function update(SaveKuisRequest $request, Kuis $kuis, SaveQuiz $save): RedirectResponse
    {
        $quiz = $this->assigned($request)->findOrFail($kuis->id);
        $save->handle($request->user(), $request->validated(), $quiz);

        return redirect()->route('asprak.kuis.index')->with('status', 'Kuis berhasil diperbarui.');
    }

    /** @return Builder<Kuis> */
    private function assigned(Request $request): Builder
    {
        return Kuis::query()->whereHas('kelasPraktikum', fn (Builder $query): Builder => $query->assignedToAsprak($request->user()));
    }
}
