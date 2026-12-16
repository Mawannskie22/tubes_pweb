<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataKuliah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MataKuliahController extends Controller
{
    /**
     * Show every mata kuliah on the admin dashboard.
     */
    public function index(): View
    {
        return view('lms.screen', [
            'role' => 'admin',
            'page' => 'mata-kuliah',
            'title' => 'Mata kuliah',
            'subtitle' => 'Daftar mata kuliah yang membuka kelas praktikum.',
            'mataKuliah' => MataKuliah::query()->orderBy('kode')->get(),
        ]);
    }

    /**
     * Store a newly created mata kuliah.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:mata_kuliah,kode'],
            'nama' => ['required', 'string', 'max:120'],
            'sks' => ['required', 'integer', 'between:1,6'],
            'semester' => ['required', 'in:Ganjil,Genap'],
        ], [
            'kode.required' => 'Kode mata kuliah wajib diisi.',
            'kode.max' => 'Kode mata kuliah maksimal 20 karakter.',
            'kode.unique' => 'Kode mata kuliah sudah dipakai.',
            'nama.required' => 'Nama mata kuliah wajib diisi.',
            'nama.max' => 'Nama mata kuliah maksimal 120 karakter.',
            'sks.required' => 'SKS wajib diisi.',
            'sks.integer' => 'SKS harus berupa angka.',
            'sks.between' => 'SKS harus antara 1 sampai 6.',
            'semester.required' => 'Semester wajib dipilih.',
            'semester.in' => 'Semester harus Ganjil atau Genap.',
        ]);

        MataKuliah::create([...$data, 'is_active' => true]);

        return redirect()
            ->route('admin.mata-kuliah.index')
            ->with('status', 'Mata kuliah '.$data['kode'].' berhasil ditambahkan.');
    }
}
