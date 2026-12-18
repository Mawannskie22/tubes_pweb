<?php

namespace App\Http\Requests\Admin;

use App\Models\MataKuliah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class SaveMataKuliahRequest extends FormRequest
{
    /** @return array{kode: list<string|Unique>, nama: list<string>, sks: list<string>, semester: list<string>} */
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:20', Rule::unique(MataKuliah::class, 'kode')->ignore($this->route('mataKuliah'))],
            'nama' => ['required', 'string', 'max:120'],
            'sks' => ['required', 'integer', 'between:1,6'],
            'semester' => ['required', 'in:Ganjil,Genap'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode mata kuliah wajib diisi.',
            'kode.string' => 'Masukkan kode mata kuliah yang valid.',
            'kode.max' => 'Kode mata kuliah maksimal 20 karakter.',
            'kode.unique' => 'Kode mata kuliah sudah dipakai.',
            'nama.required' => 'Nama mata kuliah wajib diisi.',
            'nama.string' => 'Masukkan nama mata kuliah yang valid.',
            'nama.max' => 'Nama mata kuliah maksimal 120 karakter.',
            'sks.required' => 'SKS wajib diisi.',
            'sks.integer' => 'SKS harus berupa angka.',
            'sks.between' => 'SKS harus antara 1 sampai 6.',
            'semester.required' => 'Semester wajib dipilih.',
            'semester.in' => 'Semester harus Ganjil atau Genap.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        $mataKuliah = $this->route('mataKuliah');

        return $mataKuliah === null
            ? route('admin.mata-kuliah.index')
            : route('admin.mata-kuliah.edit', $mataKuliah);
    }
}
