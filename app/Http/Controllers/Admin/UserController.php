<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\SaveUserAccount;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterUsersRequest;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(FilterUsersRequest $request): View
    {
        $filters = $request->validated();
        $search = $filters['search'] ?? '';
        $selectedRole = $filters['role'] ?? null;

        $users = User::query()
            ->whereIn('role', [UserRole::Asprak->value, UserRole::Praktikan->value])
            ->when($search !== '', fn (Builder $query): Builder => $query->whereAny(['name', 'nim', 'email'], 'like', '%'.$search.'%'))
            ->when($selectedRole !== null, fn (Builder $query): Builder => $query->where('role', $selectedRole))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15, ['id', 'name', 'email', 'nim', 'role', 'is_active'])
            ->appends($filters);

        return view('lms.admin.pengguna', compact('users', 'search', 'selectedRole'));
    }

    public function create(): View
    {
        return view('lms.admin.pengguna.form', ['user' => null]);
    }

    public function store(SaveUserRequest $request, SaveUserAccount $saveUser): RedirectResponse
    {
        $saveUser->handle($request->user(), $request->validated());

        return redirect()->route('admin.pengguna.index')->with('status', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        abort_unless(in_array($user->role, [UserRole::Asprak, UserRole::Praktikan], true), 403);

        return view('lms.admin.pengguna.form', compact('user'));
    }

    public function update(SaveUserRequest $request, User $user, SaveUserAccount $saveUser): RedirectResponse
    {
        $saveUser->handle($request->user(), $request->validated(), $user);

        return redirect()->route('admin.pengguna.index')->with('status', 'Perubahan pengguna berhasil disimpan.');
    }

    /**
     * [FITUR: PENGGUNA] Nonaktifkan akun agar tidak bisa masuk kembali.
     */
    public function deactivate(Request $request, User $user, SaveUserAccount $saveUser): RedirectResponse
    {
        $saveUser->handle($request->user(), ['is_active' => false], $user);

        return redirect()->route('admin.pengguna.index')->with('status', 'Akun pengguna dinonaktifkan.');
    }
}
