<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class SaveKelasPraktikumRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $code = $this->input('kode');

        if (is_string($code)) {
            $this->merge(['kode' => Str::upper($code)]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'mata_kuliah_id' => ['required', 'integer', 'min:1'],
            'kode' => ['required', 'string', 'alpha_dash:ascii', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'tahun_ajaran' => ['required', 'string', 'regex:/\A[0-9]{4}\/[0-9]{4}\z/'],
            'is_active' => ['required', 'boolean'],
            'asisten_ids' => ['sometimes', 'array', 'list'],
            'asisten_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'bobot_tp' => ['required', 'integer', 'between:0,100'],
            'bobot_tr' => ['required', 'integer', 'between:0,100'],
            'bobot_kuis' => ['required', 'integer', 'between:0,100'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $validator->errors()->has('tahun_ajaran')) {
                    [$start, $end] = array_map('intval', explode('/', $this->input('tahun_ajaran')));
                    if ($end !== $start + 1) {
                        $validator->errors()->add('tahun_ajaran', 'Tahun ajaran harus terdiri dari dua tahun berurutan.');
                    }
                }

                if (! $validator->errors()->hasAny(['bobot_tp', 'bobot_tr', 'bobot_kuis'])) {
                    $total = $this->integer('bobot_tp') + $this->integer('bobot_tr') + $this->integer('bobot_kuis');
                    if ($total !== 100) {
                        $validator->errors()->add('bobot', 'Total bobot TP, TR, dan kuis harus tepat 100%.');
                    }
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'mata_kuliah_id' => 'mata kuliah',
            'kode' => 'kode kelas',
            'tahun_ajaran' => 'tahun ajaran',
            'is_active' => 'status kelas',
            'asisten_ids' => 'asisten',
            'asisten_ids.*' => 'asisten',
            'bobot_tp' => 'bobot TP',
            'bobot_tr' => 'bobot TR',
            'bobot_kuis' => 'bobot kuis',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'integer' => ':Attribute harus berupa bilangan bulat.',
            'min.numeric' => ':Attribute tidak valid.',
            'between.numeric' => ':Attribute harus antara :min dan :max.',
            'max.string' => ':Attribute maksimal :max karakter.',
            'tahun_ajaran.regex' => 'Gunakan format tahun ajaran seperti 2026/2027.',
            'kode.alpha_dash' => 'Kode kelas hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah.',
            'semester.in' => 'Pilih semester Ganjil atau Genap.',
            'is_active.boolean' => 'Pilih status kelas yang valid.',
            'asisten_ids.array' => 'Pilih asisten dari daftar.',
            'asisten_ids.list' => 'Pilih asisten dari daftar.',
            'asisten_ids.*.distinct' => 'Asisten yang sama hanya boleh dipilih sekali.',
        ];
    }
}
