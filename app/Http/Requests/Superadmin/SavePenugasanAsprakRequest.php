<?php

namespace App\Http\Requests\Superadmin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePenugasanAsprakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SuperAdmin;
    }

    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        return [
            'asisten_ids' => ['sometimes', 'array', 'list'],
            'asisten_ids.*' => [
                'required', 'integer', 'distinct',
                Rule::exists(User::class, 'id')->where('role', UserRole::Asprak->value)->where('is_active', true),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'asisten_ids.array' => 'Pilih Asprak dari daftar.',
            'asisten_ids.list' => 'Pilih Asprak dari daftar.',
            'asisten_ids.*.required' => 'Pilih Asprak yang valid.',
            'asisten_ids.*.integer' => 'Pilih Asprak yang valid.',
            'asisten_ids.*.distinct' => 'Asprak yang sama hanya boleh dipilih sekali.',
            'asisten_ids.*.exists' => 'Pilih hanya akun Asprak yang aktif.',
        ];
    }
}
