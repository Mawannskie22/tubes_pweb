<?php

namespace App\Http\Requests\Asprak;

use App\Models\KelasPraktikum;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

class SaveTugasRequest extends FormRequest
{
    public function authorize(): Response
    {
        $task = $this->route('tugas');

        return $task === null || KelasPraktikum::query()->assignedToAsprak($this->user())->whereKey($task->kelas_praktikum_id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * [FITUR: TEST CASE] Validasi input, output yang diharapkan, bobot poin dan penanda contoh publik.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'kelas_praktikum_id' => $this->route('tugas') === null ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:10000'],
            'jenis' => ['required', 'in:TP,TR'],
            'tipe_pengumpulan' => ['required', 'in:repository,berkas,kode'],
            'test_cases' => $this->input('tipe_pengumpulan') === 'kode' ? ['required', 'array', 'between:1,8'] : ['prohibited'],
            'test_cases.*.stdin' => ['nullable', 'string', 'max:2000'],
            'test_cases.*.expected_output' => ['required_with:test_cases', 'string', 'max:2000'],
            'test_cases.*.poin' => ['required_with:test_cases', 'integer', 'between:1,100'],
            'test_cases.*.is_sample' => ['required_with:test_cases', 'boolean'],
            'tenggat' => ['required', 'date_format:Y-m-d\TH:i'],
            'published' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kelas_praktikum_id' => 'Pilih kelas yang ditugaskan kepadamu.',
            'judul.required' => 'Judul tugas wajib diisi.',
            'judul.max' => 'Judul tugas maksimal 150 karakter.',
            'deskripsi.required' => 'Instruksi tugas wajib diisi.',
            'deskripsi.max' => 'Instruksi tugas maksimal 10.000 karakter.',
            'jenis' => 'Pilih jenis tugas TP atau TR.',
            'tipe_pengumpulan' => 'Pilih jenis pengumpulan yang tersedia.',
            'test_cases.required' => 'Tugas kode membutuhkan minimal satu test case.',
            'test_cases.between' => 'Jumlah test case maksimal delapan.',
            'test_cases.*.poin' => 'Bobot test case harus antara 1 sampai 100.',
            'tenggat' => 'Masukkan tanggal dan waktu tenggat dalam WIB.',
            'published' => 'Pilih status Draft atau Terbit.',
        ];
    }
}
