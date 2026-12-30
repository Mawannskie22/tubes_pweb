<?php

namespace App\Http\Controllers\Praktikan;

use App\Http\Controllers\Controller;
use App\Models\TugasPraktikum;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TugasController extends Controller
{
    public function index(Request $request): View
    {
        $tasks = $this->visibleTasks($request->user())
            ->orderBy('tenggat_at')->orderBy('id')->paginate(15);

        return view('lms.praktikan.tugas.index', compact('tasks'));
    }

    /**
     * [FITUR: TEST CASE] Muat hanya contoh publik dan riwayat milik Praktikan yang sedang masuk.
     */
    public function show(Request $request, TugasPraktikum $tugas): View
    {
        $task = $this->visibleTasks($request->user())->with([
            'submissions' => fn ($query) => $query->where('praktikan_id', $request->user()->id)->orderBy('attempt_number'),
            'testCases' => fn ($query) => $query->where('is_sample', true),
        ])->findOrFail($tugas->id);

        return view('lms.praktikan.tugas.show', compact('task'));
    }

    /** @return Builder<TugasPraktikum> */
    private function visibleTasks(User $praktikan): Builder
    {
        return TugasPraktikum::query()->published()
            ->whereHas('kelasPraktikum', fn (Builder $query): Builder => $query->enrolledByPraktikan($praktikan))
            ->with('kelasPraktikum.mataKuliah');
    }
}
