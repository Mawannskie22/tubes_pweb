{{-- [FITUR: NAVIGASI] Susun menu per peran. Middleware EnsureUserHasRole tetap memeriksa akses ke URL. --}}
@php
    $user = auth()->user();
    $navigation = match ($role) {
        'praktikan' => [
            ['dashboard', 'Beranda'], ['tugas', 'Tugas'], ['kuis', 'Kuis'],
            ['materi', 'Materi'], ['nilai', 'Nilai'], ['enrollment', 'Pendaftaran kelas'],
        ],
        'asprak' => [
            ['dashboard', 'Beranda'], ['antrean', 'Penilaian'],
            ['tugas', 'Tugas'], ['materi', 'Materi'], ['kuis', 'Kuis'], ['rekap', 'Rekap nilai'],
        ],
        'superadmin' => [
            ['dashboard', 'Beranda'], ['aslab', 'Akun Aslab'], ['penugasan', 'Penugasan Asprak'],
        ],
        default => [
            ['dashboard', 'Ringkasan'], ['pengguna', 'Pengguna'],
            ['mata-kuliah', 'Mata kuliah'], ['kelas', 'Kelas'],
            ['enrollment', 'Enrollment'], ['bantuan', 'Bantuan'],
        ],
    };
    $activePage = match ($page) {
        default => $page,
    };
@endphp

<aside id="navigation" class="sidebar" aria-label="Navigasi {{ $role }}">
    <a class="brand" aria-label="LMS Labor" href="{{ $user->role->dashboardUrl() }}">
        <x-mark />
        <strong>LMS Labor</strong>
        <small>Telkom University</small>
    </a>
    <button type="button" class="drawer-close" data-modal-close>Tutup menu</button>
    <p class="nav-caption">{{ $role === 'admin' ? 'ADMINISTRASI' : ($role === 'superadmin' ? 'DOSEN KOORDINATOR' : 'RUANG AKADEMIK') }}</p>
    <nav class="side-nav" aria-label="{{ in_array($role, ['admin', 'superadmin'], true) ? 'Menu pengelola' : 'Menu utama' }}">
        @foreach ($navigation as [$destination, $label])
            @php
                $url = match (true) {
                    $role === 'admin' => route('admin.'.$destination.'.index'),
                    $role === 'superadmin' => route('superadmin.'.$destination.'.index'),
                    in_array($destination, ['tugas', 'materi', 'kuis', 'nilai', 'rekap'], true) => route($role.'.'.$destination.'.index'),
                    $role === 'asprak' && $destination === 'antrean' => route('asprak.antrean.index'),
                    $role === 'praktikan' && $destination === 'enrollment' => route('praktikan.enrollment.index'),
                    default => route('lms.screen', ['role' => $role, 'page' => $destination]),
                };
            @endphp
            <a class="nav-link {{ $activePage === $destination ? 'is-active' : '' }}" href="{{ $url }}" title="{{ $label }}" aria-label="{{ $label }}" @if ($activePage === $destination) aria-current="page" @endif>
                <span class="nav-icon" aria-hidden="true">@include('lms.partials.navigation-icon', ['name' => $destination])</span>
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
    <div class="sidebar-bottom">
        @if (! in_array($role, ['admin', 'superadmin'], true))<a class="text-link sidebar-help" title="Butuh bantuan?" aria-label="Butuh bantuan?" href="{{ route('help.create') }}"><span class="nav-icon" aria-hidden="true">@include('lms.partials.navigation-icon', ['name' => 'bantuan'])</span><span>Butuh bantuan?</span></a>@endif
    </div>
</aside>
