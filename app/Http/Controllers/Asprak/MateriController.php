<?php

namespace App\Http\Controllers\Asprak;

use App\Actions\SaveClassContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Asprak\SaveMateriRequest;
use App\Models\KelasPraktikum;
use App\Models\MateriPraktikum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MateriController extends Controller
{
    public function index(Request $request): View
    {
        $materials = MateriPraktikum::query()
            ->whereHas('kelasPraktikum', fn (Builder $query): Builder => $query->assignedToAsprak($request->user()))
            ->with('kelasPraktikum.mataKuliah')
            ->orderByDesc('updated_at')->orderByDesc('id')->paginate(15);

        return view('lms.asprak.materi.index', compact('materials'));
    }

    public function create(Request $request): View
    {
        $classes = KelasPraktikum::query()->assignedToAsprak($request->user())->with('mataKuliah:id,nama')
            ->orderBy('kode')->orderBy('id')->get();

        return $this->form(null, $classes);
    }

    public function store(SaveMateriRequest $request, SaveClassContent $save): RedirectResponse
    {
        $kelas = KelasPraktikum::query()->assignedToAsprak($request->user())->findOrFail($request->integer('kelas_praktikum_id'));
        $save->materi($request->user(), $kelas->id, $request->validated(), $request->boolean('published'), $request->file('file'));

        return redirect()->route('asprak.materi.index')->with('status', 'Materi berhasil disimpan.');
    }

    public function edit(Request $request, MateriPraktikum $materi): View
    {
        $kelas = KelasPraktikum::query()->assignedToAsprak($request->user())
            ->with('mataKuliah:id,nama')->findOrFail($materi->kelas_praktikum_id);

        return $this->form($materi, collect([$kelas]));
    }

    public function update(SaveMateriRequest $request, MateriPraktikum $materi, SaveClassContent $save): RedirectResponse
    {
        $kelas = KelasPraktikum::query()->assignedToAsprak($request->user())->findOrFail($materi->kelas_praktikum_id);
        $save->materi($request->user(), $kelas->id, $request->validated(), $request->boolean('published'), $request->file('file'), $materi);

        return redirect()->route('asprak.materi.index')->with('status', 'Perubahan materi berhasil disimpan.');
    }

    /** @param Collection<int, KelasPraktikum> $classes */
    private function form(?MateriPraktikum $material, Collection $classes): View
    {
        $uploadLimit = SaveMateriRequest::uploadLimit();

        return view('lms.asprak.materi.form', compact('material', 'classes', 'uploadLimit'));
    }
}
