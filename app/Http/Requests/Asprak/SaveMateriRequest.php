<?php

namespace App\Http\Requests\Asprak;

use App\Models\KelasPraktikum;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class SaveMateriRequest extends FormRequest
{
    public function authorize(): Response
    {
        $material = $this->route('materi');

        return $material === null || KelasPraktikum::query()->assignedToAsprak($this->user())->whereKey($material->kelas_praktikum_id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $creating = $this->route('materi') === null;

        return [
            'kelas_praktikum_id' => $creating ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'file' => [$creating ? 'required' : 'nullable', 'file', 'extensions:pdf', 'mimes:pdf', 'max:'.self::uploadLimit()],
            'published' => ['required', 'boolean'],
        ];
    }

    public static function uploadLimit(): int
    {
        return min(10240, intdiv((int) UploadedFile::getMaxFilesize(), 1024));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kelas_praktikum_id' => 'Pilih kelas yang ditugaskan kepadamu.',
            'judul.required' => 'Judul materi wajib diisi.',
            'judul.max' => 'Judul materi maksimal 150 karakter.',
            'deskripsi.max' => 'Deskripsi materi maksimal 5.000 karakter.',
            'file.required' => 'Unggah file PDF materi.',
            'file.extensions' => 'Pilih file dengan ekstensi .pdf.',
            'file.mimes' => 'Isi file harus berupa PDF.',
            'file.max' => 'Ukuran PDF maksimal :max KB.',
            'file.uploaded' => 'PDF gagal diunggah. Periksa ukuran file dan coba lagi.',
            'published' => 'Pilih status Draft atau Terbit.',
        ];
    }
}
