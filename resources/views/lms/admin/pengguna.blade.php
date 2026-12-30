@extends('lms.layouts.app', [
    'role' => 'admin',
    'page' => 'pengguna',
    'title' => 'Pengguna dan peran',
    'subtitle' => 'Kelola akun Asprak dan Praktikan.',
])

@section('actions')
    <a class="button button--dark" href="{{ route('admin.pengguna.create') }}">Tambah pengguna</a>
@endsection

{{-- [FITUR: PENGGUNA] Daftar akun, pencarian, filter peran dan tindakan Admin. --}}
@section('content')
    @if (session('status'))
        <p class="flash-note" role="status">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <p class="form-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="admin-panel" aria-labelledby="users-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="users-heading">Daftar pengguna</h2>
                <p>{{ $users->total() }} {{ $search !== '' || $selectedRole ? 'pengguna ditemukan' : 'akun terdaftar' }}</p>
            </div>

        </div>

        <form class="flex flex-wrap items-end gap-3 px-4 pb-4 sm:px-6" method="GET" action="{{ route('admin.pengguna.index') }}">
            <div class="grid min-w-0 flex-1 basis-56 gap-1.5">
                <label class="text-sm font-semibold" for="users-search">Cari pengguna</label>
                <input class="input" id="users-search" name="search" type="search" value="{{ $search }}" placeholder="Nama, NIM, atau email" maxlength="120">
            </div>
            <div class="grid min-w-0 flex-1 basis-40 gap-1.5 sm:max-w-52">
                <label class="text-sm font-semibold" for="users-role">Peran</label>
                <select class="input" id="users-role" name="role">
                    <option value="">Semua peran</option>
                    @foreach ([\App\Enums\UserRole::Asprak, \App\Enums\UserRole::Praktikan] as $option)
                        <option value="{{ $option->value }}" @selected($selectedRole === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button class="button button--soft" type="submit">Terapkan</button>
                @if ($search !== '' || $selectedRole)
                    <a class="button text-link" href="{{ route('admin.pengguna.index') }}">Hapus filter</a>
                @endif
            </div>
        </form>

        @if ($users->count() > 0)
            <p class="admin-scroll-hint">Geser tabel untuk melihat kolom lainnya.</p>
            <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="users-heading" tabindex="0">
                <table class="admin-table" aria-labelledby="users-heading">
                    <thead>
                        <tr>
                            <th scope="col">Nama / NIM</th>
                            <th scope="col">Email</th>
                            <th scope="col">Peran</th>
                            <th scope="col">Status</th>
                            <th scope="col">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>
                                    <strong>{{ $user->name }}</strong>
                                    @if ($user->nim)
                                        <small>{{ $user->nim }}</small>
                                    @endif
                                </td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->role->label() }}</td>
                                <td>
                                    <span @class(['badge', 'badge--green' => $user->is_active, 'badge--amber' => ! $user->is_active])>
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <a class="button text-link" href="{{ route('admin.pengguna.edit', $user) }}" aria-label="Edit akun {{ $user->name }}">Edit</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="admin-empty">
                {{ $search !== '' || $selectedRole ? 'Tidak ada pengguna yang cocok. Coba kata kunci atau peran lain.' : 'Belum ada pengguna di halaman ini.' }}
            </p>
        @endif

        @if ($users->hasPages())
            <div class="px-4 py-4 sm:px-6">
                {{ $users->links() }}
            </div>
        @endif
    </section>
@endsection
