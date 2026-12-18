<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user === null || in_array($user->role, [UserRole::Asprak, UserRole::Praktikan], true);
    }

    protected function prepareForValidation(): void
    {
        foreach (['email', 'nim'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => $field === 'email' ? Str::lower($value) : Str::upper($value)]);
            }
        }
    }

    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        $user = $this->route('user');
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique(User::class, 'email')->ignore($user)],
            'nim' => ['nullable', 'string', 'alpha_dash:ascii', 'max:30', Rule::unique(User::class, 'nim')->ignore($user)],
            'role' => ['required', Rule::in([UserRole::Asprak->value, UserRole::Praktikan->value])],
        ];

        if ($user === null) {
            $rules['password'] = [
                'bail', 'required', 'string', 'min:8', 'confirmed',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, chr(0))) {
                        $fail('Kata sandi maksimal 72 byte dan harus berupa teks yang valid.');
                    }
                },
            ];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.string' => 'Masukkan nama yang valid.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.string' => 'Masukkan alamat email yang valid.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Email maksimal 254 karakter.',
            'email.unique' => 'Email sudah dipakai.',
            'nim.alpha_dash' => 'NIM hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah.',
            'nim.string' => 'Masukkan NIM yang valid.',
            'nim.max' => 'NIM maksimal 30 karakter.',
            'nim.unique' => 'NIM sudah dipakai.',
            'role.required' => 'Peran wajib dipilih.',
            'role.in' => 'Pilih peran dari daftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
