<?php

namespace App\Http\Requests\Praktikan;

use App\Models\TugasPraktikum;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class SaveSubmissionRequest extends FormRequest
{
    public function authorize(): Response
    {
        $task = $this->route('tugas');

        return $task instanceof TugasPraktikum
            && TugasPraktikum::query()->published()->whereKey($task->id)
                ->whereHas('kelasPraktikum', fn ($query) => $query->enrolledByPraktikan($this->user()))->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * [FITUR: PENGUMPULAN] Sesuaikan validasi dengan tipe tugas, termasuk berkas PDF/ZIP atau kode dan bahasa yang diizinkan.
     *
     * @return array<string, list<string|In>>
     */
    public function rules(): array
    {
        return match ($this->route('tugas')->tipe_pengumpulan) {
            'repository' => [
                'repository_url' => ['required', 'url:http,https', 'max:2048'],
                'berkas' => ['prohibited'], 'source_code' => ['prohibited'], 'language' => ['prohibited'],
            ],
            'berkas' => [
                'berkas' => ['required', 'file', 'mimes:pdf,zip', 'max:2048'],
                'repository_url' => ['prohibited'], 'source_code' => ['prohibited'], 'language' => ['prohibited'],
            ],
            'kode' => [
                'source_code' => ['required', 'string', 'max:32000'],
                'language' => ['required', Rule::in([$this->route('tugas')->programmingLanguage()])],
                'repository_url' => ['prohibited'], 'berkas' => ['prohibited'],
            ],
            default => [],
        };
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'repository_url.required' => 'Tautan repository wajib diisi.',
            'repository_url.url' => 'Masukkan tautan HTTP atau HTTPS yang valid.',
            'berkas.required' => 'Berkas wajib diunggah.',
            'berkas.mimes' => 'Berkas harus berupa PDF atau ZIP.',
            'berkas.max' => 'Ukuran berkas maksimal 2 MB.',
            'source_code.required' => 'Kode program wajib diisi.',
            'source_code.max' => 'Kode program maksimal 32.000 karakter.',
            'language' => 'Bahasa pemrograman harus sesuai dengan mata kuliah.',
        ];
    }
}
