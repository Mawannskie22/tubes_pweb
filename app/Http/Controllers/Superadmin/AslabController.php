<?php

namespace App\Http\Controllers\Superadmin;

use App\Actions\Superadmin\SaveAslabAccount;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\SaveAslabRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AslabController extends Controller
{
    /**
     * [FITUR: ASLAB] Daftar Aslab diambil dari pengguna dengan peran Admin.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:120']]);
        $search = $filters['search'] ?? '';

        $accounts = User::query()->where('role', UserRole::Admin->value)
            ->when($search !== '', fn (Builder $query): Builder => $query->whereAny(['name', 'email'], 'like', '%'.$search.'%'))
            ->orderBy('name')->orderBy('id')
            ->paginate(15, ['id', 'name', 'email', 'is_active'])
            ->appends($filters);

        return view('lms.superadmin.aslab.index', compact('accounts', 'search'));
    }

    public function create(): View
    {
        return view('lms.superadmin.aslab.form', ['user' => null]);
    }

    public function store(SaveAslabRequest $request, SaveAslabAccount $saveAslab): RedirectResponse
    {
        $saveAslab->handle($request->user(), $request->validated());

        return redirect()->route('superadmin.aslab.index')->with('status', 'Akun Aslab berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        abort_unless($user->role === UserRole::Admin, 403);

        return view('lms.superadmin.aslab.form', compact('user'));
    }

    public function update(SaveAslabRequest $request, User $user, SaveAslabAccount $saveAslab): RedirectResponse
    {
        $saveAslab->handle($request->user(), $request->validated(), $user);

        return redirect()->route('superadmin.aslab.index')->with('status', 'Akun Aslab berhasil diperbarui.');
    }

    public function deactivate(Request $request, User $user, SaveAslabAccount $saveAslab): RedirectResponse
    {
        $saveAslab->handle($request->user(), ['is_active' => false], $user);

        return redirect()->route('superadmin.aslab.index')->with('status', 'Akun Aslab dinonaktifkan.');
    }

    public function activate(Request $request, User $user, SaveAslabAccount $saveAslab): RedirectResponse
    {
        $saveAslab->handle($request->user(), ['is_active' => true], $user);

        return redirect()->route('superadmin.aslab.index')->with('status', 'Akun Aslab diaktifkan.');
    }
}
