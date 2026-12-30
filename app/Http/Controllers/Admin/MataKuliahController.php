<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveMataKuliahRequest;
use App\Models\MataKuliah;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MataKuliahController extends Controller
{
    public function index(): View
    {
        return view('lms.admin.mata-kuliah', [
            'mataKuliah' => MataKuliah::query()->orderBy('kode')->get(),
        ]);
    }

    public function store(SaveMataKuliahRequest $request): RedirectResponse
    {
        $mataKuliah = new MataKuliah(['is_active' => true]);
        $this->saveDetails($mataKuliah, $request->validated());

        return redirect()
            ->route('admin.mata-kuliah.index')
            ->with('status', 'Mata kuliah '.$mataKuliah->kode.' berhasil ditambahkan.');
    }

    public function edit(MataKuliah $mataKuliah): View
    {
        return view('lms.admin.mata-kuliah.edit', ['course' => $mataKuliah]);
    }

    public function update(SaveMataKuliahRequest $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $this->saveDetails($mataKuliah, $request->validated());

        return redirect()
            ->route('admin.mata-kuliah.index')
            ->with('status', 'Perubahan mata kuliah '.$mataKuliah->kode.' berhasil disimpan.');
    }

    /**
     * [FITUR: MATA KULIAH] Ubah status mata kuliah yang ikut menentukan apakah kelas terbuka untuk pendaftaran.
     */
    public function updateStatus(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $request->validate(
            ['is_active' => ['required', 'boolean']],
            ['is_active.required' => 'Status mata kuliah wajib dipilih.', 'is_active.boolean' => 'Status mata kuliah tidak valid.'],
        );

        $active = $request->boolean('is_active');
        MataKuliah::query()->whereKey($mataKuliah->getKey())->update(['is_active' => $active]);

        return redirect()
            ->route('admin.mata-kuliah.edit', $mataKuliah)
            ->with('status', 'Mata kuliah '.$mataKuliah->kode.($active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    /** @param array{kode: string, nama: string, sks: int|string, semester: string} $data */
    private function saveDetails(MataKuliah $mataKuliah, array $data): void
    {
        try {
            $mataKuliah->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['kode' => 'Kode mata kuliah sudah dipakai.']);
        }
    }
}
