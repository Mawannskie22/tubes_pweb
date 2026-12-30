@extends('lms.layouts.app', [
    'role' => 'superadmin',
    'page' => 'aslab',
    'title' => 'Akun Aslab',
    'subtitle' => 'Kelola administrator operasional praktikum.',
    'showClassContext' => false,
])

@section('actions')
    <a class="button button--dark" href="{{ route('superadmin.aslab.create') }}">Tambah Aslab</a>
@endsection

{{-- [FITUR: ASLAB] Dosen Koordinator mengatur akun Admin laboratorium dari daftar ini. --}}
@section('content')
    @if (session('status'))
        <p class="flash-note" role="status">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <p class="form-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="admin-panel" aria-labelledby="aslab-heading">
        <div class="admin-section-heading">
            <div>
                <h2 id="aslab-heading">Daftar Aslab</h2>
                <p>{{ $accounts->total() }} {{ $search !== '' ? 'akun ditemukan' : 'akun terdaftar' }}</p>
            </div>

        </div>

        <form class="flex flex-wrap items-end gap-3 px-4 pb-4 sm:px-6" method="GET" action="{{ route('superadmin.aslab.index') }}">
            <div class="grid min-w-0 flex-1 basis-56 gap-1.5">
                <label class="text-sm font-semibold" for="aslab-search">Cari Aslab</label>
                <input class="input" id="aslab-search" name="search" type="search" value="{{ $search }}" placeholder="Nama atau email" maxlength="120">
            </div>
            <button class="button button--soft" type="submit">Cari</button>
            @if ($search !== '')
                <a class="button text-link" href="{{ route('superadmin.aslab.index') }}">Hapus filter</a>
            @endif
        </form>

        @if ($accounts->isNotEmpty())
            <p class="admin-scroll-hint">Geser tabel untuk melihat kolom lainnya.</p>
            <div class="table-wrap admin-table-scroll" role="region" aria-labelledby="aslab-heading" tabindex="0">
                <table class="admin-table" aria-labelledby="aslab-heading">
                    <thead>
                        <tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($accounts as $account)
                            <tr>
                                <td><strong>{{ $account->name }}</strong></td>
                                <td>{{ $account->email }}</td>
                                <td><span @class(['badge', 'badge--green' => $account->is_active, 'badge--amber' => ! $account->is_active])>{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td><a class="button text-link" href="{{ route('superadmin.aslab.edit', $account) }}" aria-label="Edit akun {{ $account->name }}">Edit</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="admin-empty">{{ $search !== '' ? 'Tidak ada Aslab yang cocok dengan pencarian.' : 'Belum ada akun Aslab.' }}</p>
        @endif

        @if ($accounts->hasPages())
            <div class="px-4 py-4 sm:px-6">{{ $accounts->links() }}</div>
        @endif
    </section>
@endsection
