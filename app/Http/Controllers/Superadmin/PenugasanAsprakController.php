<?php

namespace App\Http\Controllers\Superadmin;

use App\Actions\Superadmin\SavePenugasanAsprak;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\SavePenugasanAsprakRequest;
use App\Models\KelasPraktikum;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PenugasanAsprakController extends Controller
{
    public function index(): View
    {
        $classes = KelasPraktikum::query()
            ->with(['mataKuliah:id,kode,nama', 'asisten:id,name,role,is_active'])
            ->orderByDesc('tahun_ajaran')->orderBy('semester')->orderBy('kode')->orderBy('id')
            ->paginate(15);

        $assistants = $this->activeAssistants();

        return view('lms.superadmin.penugasan.index', compact('classes', 'assistants'));
    }

    public function edit(KelasPraktikum $kelas): View
    {
        $kelas->load(['mataKuliah:id,kode,nama', 'asisten:id,name,role,is_active']);
        $assistants = $this->activeAssistants();
        $assignedAssistantIds = $kelas->asisten->filter(fn (User $assistant): bool => $assistant->role === UserRole::Asprak && $assistant->is_active)
            ->modelKeys();

        return view('lms.superadmin.penugasan.edit', compact('kelas', 'assistants', 'assignedAssistantIds'));
    }

    public function update(SavePenugasanAsprakRequest $request, KelasPraktikum $kelas, SavePenugasanAsprak $savePenugasan): RedirectResponse
    {
        $savePenugasan->handle($request->user(), $kelas, $request->validated('asisten_ids', []));

        return redirect()->route('superadmin.penugasan.index')->with('status', 'Penugasan Asprak kelas '.$kelas->kode.' berhasil disimpan.');
    }

    /** @return Collection<int, User> */
    private function activeAssistants(): Collection
    {
        return User::query()->activeAsprak()
            ->withCount(['kelasDiajar as kelas_aktif_count' => fn (Builder $query): Builder => $query->where('is_active', true)])
            ->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'email']);
    }
}
