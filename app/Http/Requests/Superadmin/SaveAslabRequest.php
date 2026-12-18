<?php

namespace App\Http\Requests\Superadmin;

use App\Enums\UserRole;
use App\Http\Requests\Admin\SaveUserRequest;

class SaveAslabRequest extends SaveUserRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $this->user()?->role === UserRole::SuperAdmin
            && ($user === null || $user->role === UserRole::Admin);
    }

    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['role'] = ['prohibited'];

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...parent::messages(), 'role.prohibited' => 'Peran akun Aslab ditetapkan oleh sistem.'];
    }
}
