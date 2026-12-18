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

<aside class="sidebar" aria-label="Navigasi {{ $role }}">
    <a class="brand" href="{{ route('login') }}">
        <span class="brand-mark">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <rect x="3" y="3" width="18" height="18" rx="4" stroke="currentColor" stroke-width="2.4"/>
                <path d="M3 9h18M9 9v12" stroke="currentColor" stroke-width="2.4"/>
            </svg>
        </span>
        <strong>LMS Labor</strong>
        <small>Telkom University</small>
    </a>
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
            <a class="nav-link {{ $activePage === $destination ? 'is-active' : '' }}" href="{{ $url }}" @if ($activePage === $destination) aria-current="page" @endif>
                <span class="nav-icon" aria-hidden="true">@include('lms.partials.navigation-icon', ['name' => $destination])</span>
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
    <div class="sidebar-bottom">
        @if (! in_array($role, ['admin', 'superadmin'], true))<a class="text-link sidebar-help" href="{{ route('help.create') }}"><span class="nav-icon" aria-hidden="true">@include('lms.partials.navigation-icon', ['name' => 'bantuan'])</span>Butuh bantuan?</a>@endif
        <div class="person">
            <span class="avatar" aria-hidden="true">{{ str($user->name)->substr(0, 1)->upper() }}</span>
            <span class="sidebar-account">
                <strong>{{ $user->name }}</strong>
                <small>{{ $user->role->label() }}</small>
            </span>
        </div>
    </div>
    <form class="sidebar-logout" method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="button button--soft" type="submit"><span class="nav-icon" aria-hidden="true">@include('lms.partials.navigation-icon', ['name' => 'logout'])</span>Keluar</button>
    </form>
</aside>
