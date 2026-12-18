<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Portal Praktikum</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-body">
    <main class="login-shell">
        <section class="login-intro">
            <a class="login-brand" href="{{ route('login') }}" aria-label="Portal Praktikum">
                <span class="login-brand-mark">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="4" stroke="currentColor" stroke-width="2"/>
                        <path d="M3 9h18M9 9v12" stroke="currentColor" stroke-width="2"/>
                    </svg>
                </span>
            </a>

            <p class="login-pill">LMS LABOR</p>

            <h1 class="login-title">Satu ruang untuk praktikum yang lebih terarah.</h1>

            <p class="login-lead">Kelola kelas, pengguna, dan pembelajaran.</p>

            <div class="login-highlight">
                <span class="login-highlight-check" aria-hidden="true">✓</span>
                <div>
                    <strong>Kelola operasional dengan mudah</strong>
                    <p>Akses semua kebutuhan praktikum dalam satu dashboard.</p>
                </div>
            </div>

            <p class="login-copyright">© 2026 PRAKTIKUM • Portal akademik</p>
        </section>

        <section class="login-main">
            <div class="login-card">
                <p class="login-eyebrow">PORTAL PRAKTIKUM</p>
                <p class="login-role">AKUN KAMPUS</p>
                <h2>Selamat datang kembali</h2>
                <p class="login-subtitle">Gunakan akun kampus untuk mengakses dashboard kamu.</p>
                @if (session('status'))<p class="login-subtitle" role="status">{{ session('status') }}</p>@endif

                <form class="login-form" method="POST" action="{{ route('login.store') }}">
                    @csrf

                    @if ($errors->any())
                        <p class="login-error" role="alert">{{ $errors->first() }}</p>
                    @endif

                    <label class="login-label" for="login-email">Email institusi</label>
                    <input @class(['login-input', 'is-invalid' => $errors->has('email')]) id="login-email" name="email" type="email" autocomplete="email" placeholder="nama@kampus.ac.id" value="{{ old('email') }}" required>

                    <label class="login-label" for="login-password">Kata sandi</label>
                    <div class="login-field">
                        <input @class(['login-input', 'is-invalid' => $errors->has('password')]) id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
                        <button class="login-eye" type="button" data-password-toggle="login-password" aria-label="Tampilkan kata sandi">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z" stroke="currentColor" stroke-width="1.8"/>
                                <circle cx="12" cy="12" r="2.6" stroke="currentColor" stroke-width="1.8"/>
                            </svg>
                        </button>
                    </div>

                    <div class="login-row">
                        <label class="login-check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span>Ingat saya</span></label>
                        <a class="login-link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                    </div>

                    <button class="login-submit" type="submit">Masuk ke dashboard</button>
                </form>

                <div class="login-footer">
                    <span>Butuh bantuan akses?</span>
                    <a class="login-link" href="{{ route('help.create') }}">Hubungi administrator</a>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
