<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · LMS Labor</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @class(['admin-interface' => in_array($role, ['admin', 'superadmin'], true)])>
    @if (in_array($role, ['admin', 'superadmin'], true))
        <a class="admin-skip-link" href="#main-content">Lewati ke konten</a>
    @endif
    <div class="app-shell">
        @include('lms.partials.sidebar', ['role' => $role, 'page' => $page])
        <main class="main-content" id="main-content" tabindex="-1">
            <header class="page-header">
                <div>
                    <h1>{{ $title }}</h1>
                    <p class="subtitle">{{ $subtitle }}</p>
                </div>
                @if ($role === 'admin')
                    <div class="admin-year"><span>Tahun ajaran</span><strong>2026/2027</strong></div>
                @elseif ($showClassContext ?? true)
                    <div class="header-side"><span class="class-chip"><span>Pemrograman Web · 24-04</span><span class="class-chip-caret" aria-hidden="true">⌄</span></span></div>
                @endif
            </header>
            <div class="screen-body screen-body--{{ $role }} screen-body--{{ $page }}">
                @yield('content')
            </div>
        </main>
    </div>
    @stack('scripts')
</body>
</html>
