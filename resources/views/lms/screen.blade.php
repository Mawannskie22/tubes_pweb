<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · LMS Labor</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @php
        $navigation = match ($role) {
            'praktikan' => [
                ['dashboard', 'Beranda', '⌂'], ['tugas', 'Tugas', '▤'], ['kuis', 'Kuis', '◫'],
                ['materi', 'Materi', '▣'], ['nilai', 'Nilai', '◈'],
            ],
            'asprak' => [
                ['dashboard', 'Beranda', '⌂'], ['antrean', 'Penilaian', '▤'],
                ['tugas', 'Tugas & kuis', '◫'], ['rekap', 'Rekap nilai', '◈'],
            ],
            default => [
                ['dashboard', 'Beranda', '⌂'], ['pengguna', 'Pengguna', '▤'],
                ['kelas', 'Kelas', '▣'], ['enrollment', 'Enrollment', '◈'],
            ],
        };
        $activePage = match ($page) {
            'detail-tugas', 'tugas-ditutup' => 'tugas',
            'kerjakan-kuis' => 'kuis',
            'review' => 'antrean',
            default => $page,
        };
        $person = match ($role) {
            'praktikan' => ['RD', 'Rahman D.', 'Praktikan · 24-04'],
            'asprak' => ['DP', 'Dian Puspita', 'Asisten · 24-04'],
            default => ['AD', 'Admin Labor', 'Administrator'],
        };
    @endphp
    <div class="app-shell">
        <aside class="sidebar" aria-label="Navigasi {{ $role }}">
            <a class="brand" href="{{ route('login') }}">
                <span class="brand-mark">L<span>]</span></span>
                <span><strong>LMS Labor</strong><small>Telkom University</small></span>
            </a>
            <p class="nav-caption">RUANG AKADEMIK</p>
            <nav class="side-nav">
                @foreach ($navigation as [$destination, $label, $icon])
                    <a class="nav-link {{ $activePage === $destination ? 'is-active' : '' }}" href="{{ route('lms.screen', ['role' => $role, 'page' => $destination]) }}" {{ $activePage === $destination ? 'aria-current=page' : '' }}>
                        <span class="nav-icon" aria-hidden="true">{{ $icon }}</span><span>{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
            <div class="sidebar-bottom">
                <div class="person"><span class="avatar">{{ $person[0] }}</span><span><strong>{{ $person[1] }}</strong><small>{{ $person[2] }}</small></span></div>
            </div>
        </aside>
        <main class="main-content">
            <header class="page-header">
                <div>
                    <h1>{{ $title }}</h1>
                    <p class="subtitle">{{ $subtitle }}</p>
                </div>
                <div class="header-side"><span class="class-chip">{{ $role === 'admin' ? 'Tahun ajaran · 2026/2027' : 'Pemrograman Web · 24-04' }}</span></div>
            </header>
            <div class="screen-body screen-body--{{ $role }} screen-body--{{ $page }}">
                @include('lms.roles.'.$role)
            </div>
        </main>
    </div>
</body>
</html>
