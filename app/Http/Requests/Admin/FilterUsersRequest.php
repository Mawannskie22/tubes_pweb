<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class FilterUsersRequest extends FormRequest
{
    protected $redirectRoute = 'admin.pengguna.index';

    /** @return array{search: list<string>, role: list<string|Enum>} */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'search.max' => 'Kata kunci maksimal 120 karakter.',
            'search.string' => 'Kata kunci pencarian tidak valid.',
            'role.enum' => 'Pilih peran dari daftar.',
        ];
    }
}
