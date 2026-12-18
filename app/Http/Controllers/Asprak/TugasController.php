<?php

namespace App\Http\Controllers\Asprak;

use App\Actions\SaveClassContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Asprak\SaveTugasRequest;
use App\Models\KelasPraktikum;
use App\Models\TugasPraktikum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TugasController extends Controller
{
    public function index(Request $request): View
    {
        $tasks = TugasPraktikum::query()
            ->whereHas('kelasPraktikum', fn (Builder $query): Builder => $query->assignedToAsprak($request->user()))
            ->with('kelasPraktikum.mataKuliah')
            ->orderByDesc('updated_at')->orderByDesc('id')->paginate(15);

        return view('lms.asprak.tugas.index', compact('tasks'));
    }

    public function create(Request $request): View
    {
        $classes = KelasPraktikum::query()->assignedToAsprak($request->user())->with('mataKuliah:id,nama')
            ->orderBy('kode')->orderBy('id')->get();

        return view('lms.asprak.tugas.form', ['task' => null, 'classes' => $classes]);
    }

    public function store(SaveTugasRequest $request, SaveClassContent $save): RedirectResponse
    {
        $save->tugas($request->user(), $request->integer('kelas_praktikum_id'), $request->validated(), $request->boolean('published'));

        return redirect()->route('asprak.tugas.index')->with('status', 'Tugas berhasil disimpan.');
    }

    public function edit(Request $request, TugasPraktikum $tugas): View
    {
        $kelas = KelasPraktikum::query()->assignedToAsprak($request->user())
            ->with('mataKuliah:id,nama')->findOrFail($tugas->kelas_praktikum_id);

        abort_if($tugas->tipe_pengumpulan === 'kode' && $tugas->published_at !== null, 404);
        $tugas->load('testCases');

        return view('lms.asprak.tugas.form', ['task' => $tugas, 'classes' => collect([$kelas])]);
    }

    public function update(SaveTugasRequest $request, TugasPraktikum $tugas, SaveClassContent $save): RedirectResponse
    {
        $save->tugas($request->user(), $tugas->kelas_praktikum_id, $request->validated(), $request->boolean('published'), $tugas);

        return redirect()->route('asprak.tugas.index')->with('status', 'Perubahan tugas berhasil disimpan.');
    }
}
