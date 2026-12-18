<?php

namespace App\Http\Requests\Asprak;

use App\Models\KelasPraktikum;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

class SaveKuisRequest extends FormRequest
{
    public function authorize(): Response
    {
        $quiz = $this->route('kuis');

        return $quiz === null || KelasPraktikum::query()->assignedToAsprak($this->user())->whereKey($quiz->kelas_praktikum_id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'kelas_praktikum_id' => $this->route('kuis') === null ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'mulai' => ['required', 'date_format:Y-m-d\TH:i'],
            'selesai' => ['required', 'date_format:Y-m-d\TH:i'],
            'durasi_menit' => ['required', 'integer', 'between:1,180'],
            'max_attempts' => ['required', 'integer', 'between:1,3'],
            'published' => ['required', 'boolean'],
            'soal' => ['required', 'array', 'between:1,20'],
            'soal.*.pertanyaan' => ['required', 'string', 'max:2000'],
            'soal.*.opsi' => ['required', 'array:A,B,C,D'],
            'soal.*.opsi.*' => ['required', 'string', 'max:1000'],
            'soal.*.kunci' => ['required', 'in:A,B,C,D'],
            'soal.*.poin' => ['required', 'integer', 'between:1,100'],
        ];
    }
}
