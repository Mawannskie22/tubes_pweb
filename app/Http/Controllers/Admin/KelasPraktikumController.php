<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\SaveKelasPraktikum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveKelasPraktikumRequest;
use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KelasPraktikumController extends Controller
{
    public function index(): View
    {
        $classes = KelasPraktikum::query()
            ->with(['mataKuliah:id,kode,nama', 'asisten:id,name,role,is_active'])
            ->orderByDesc('tahun_ajaran')
            ->orderBy('semester')
            ->orderBy('kode')
            ->orderBy('id')
            ->paginate(15);

        return view('lms.admin.kelas', compact('classes'));
    }

    public function create(): View
    {
        return $this->form();
    }

    public function store(SaveKelasPraktikumRequest $request, SaveKelasPraktikum $saveKelas): RedirectResponse
    {
        $kelas = $saveKelas->handle($request->validated());

        return redirect()->route('admin.kelas.index')->with('status', 'Kelas '.$kelas->kode.' berhasil dibuat.');
    }

    public function edit(KelasPraktikum $kelas): View
    {
        return $this->form($kelas);
    }

    public function update(SaveKelasPraktikumRequest $request, KelasPraktikum $kelas, SaveKelasPraktikum $saveKelas): RedirectResponse
    {
        $kelas = $saveKelas->handle($request->validated(), $kelas);

        return redirect()->route('admin.kelas.index')->with('status', 'Perubahan kelas '.$kelas->kode.' berhasil disimpan.');
    }

    private function form(?KelasPraktikum $kelas = null): View
    {
        $assignedAssistantIds = $kelas?->asisten()->pluck('users.id')->all() ?? [];

        $courses = MataKuliah::query()->where('is_active', true)
            ->when($kelas !== null, fn (Builder $query): Builder => $query->orWhere('id', $kelas->mata_kuliah_id))
            ->orderBy('kode')
            ->get(['id', 'kode', 'nama', 'is_active']);

        $assistants = User::query()->where(fn (Builder $query): Builder => $query->activeAsprak()->orWhereIn('id', $assignedAssistantIds))
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'email', 'role', 'is_active']);

        return view('lms.admin.kelas.form', compact('kelas', 'courses', 'assistants', 'assignedAssistantIds'));
    }
}
