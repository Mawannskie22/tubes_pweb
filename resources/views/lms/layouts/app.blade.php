<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php($heading = $page === 'dashboard' && $role === 'asprak' ? 'Ruang pengajaran' : $title)
    <title>{{ $heading }} · LMS Labor</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @class(['admin-interface' => in_array($role, ['admin', 'superadmin'], true)])>
    <a class="admin-skip-link" href="#main-content">Lewati ke konten</a>
    <div class="app-shell">
        @include('lms.partials.sidebar')
        <dialog class="drawer" aria-label="Menu navigasi"></dialog>
        <main class="main-content" id="main-content" tabindex="-1">
            <div class="topline">
                <button type="button" class="menu-toggle" aria-label="Menu navigasi" aria-controls="navigation" aria-expanded="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" fill="none" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="3"/><path d="M10 4v16"/>
                    </svg>
                </button>
                <nav class="location" aria-label="Lokasi">
                    <a href="{{ auth()->user()->role->dashboardUrl() }}">Beranda</a>
                    @if ($page !== 'dashboard')
                        <span aria-hidden="true">/</span>{{ $title }}
                    @else
                        <span aria-hidden="true">/</span>{{ now('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMMM YYYY') }}
                    @endif
                </nav>
                <a class="compact-brand" href="{{ auth()->user()->role->dashboardUrl() }}"><x-mark /> LMS Labor</a>
                <details class="profile">
                    <summary aria-label="Profil {{ auth()->user()->name }}"><span aria-hidden="true" class="avatar">{{ str(auth()->user()->name)->substr(0,1)->upper() }}</span>
                        <span>{{ auth()->user()->name }}<small>{{ auth()->user()->role->label() }}</small></span></summary>
                    <div>
                        <strong>{{ auth()->user()->role->label() }}</strong>
                        <p>{{ auth()->user()->email }}</p>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="button button--soft" type="submit">Keluar</button>
                        </form>
                    </div>
                </details>
            </div>
            <header class="page-header">
                <div>
                    <h1>{{ $heading }}</h1>
                    @if ($page !== 'dashboard' && $subtitle)<p class="subtitle">{{ $subtitle }}</p>@endif
                </div>
                @hasSection('actions')<div class="page-actions">@yield('actions')</div>@endif
            </header>
            @if (session('status') && request()->routeIs('asprak.antrean.show'))
                <p class="flash-note" role="status">{{ session('status') }}</p>
            @endif
            <div class="screen-body screen-body--{{ $role }} screen-body--{{ $page }}">
                @yield('content')
            </div>
        </main>
    </div>
    @stack('scripts')
</body>
</html>
