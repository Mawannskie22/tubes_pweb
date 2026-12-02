<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · LMS Labor</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-body">
    <div class="login-shell">
        <section class="login-intro">
            <a class="login-brand" href="{{ route('login') }}"><span class="brand-mark">L<span>]</span></span><strong>LMS Labor</strong></a>
            <div class="login-pitch"><p class="eyebrow">LMS LABOR TELYU</p><h1>Satu tempat untuk praktikum yang lebih tertata.</h1><p>Materi, tugas, kuis, dan nilai kelasmu tersimpan dalam satu alur yang jelas.</p></div>
            <span class="login-course">Pemrograman Web · Tugas Besar</span>
        </section>
        <main class="login-main">
            <div class="login-card"><p class="eyebrow">RUANG AKADEMIK</p><h2>Selamat datang kembali</h2><p>Masuk untuk melanjutkan aktivitas praktikum.</p>
                <label class="field-label" for="login-email">Email</label><input class="input" id="login-email" type="email" autocomplete="email" placeholder="nama@telkomuniversity.ac.id">
                <label class="field-label" for="login-password">Password</label><input class="input" id="login-password" type="password" autocomplete="current-password" placeholder="••••••••••••">
                <button class="button button--dark demo-action" type="button" data-message="Autentikasi belum terhubung. Gunakan pilihan pratinjau role di bawah.">Masuk ke Labor</button>
                <div class="login-preview"><span>Pratinjau desain berdasarkan role</span><div><a href="{{ route('lms.screen', ['role' => 'praktikan', 'page' => 'dashboard']) }}">Praktikan →</a><a href="{{ route('lms.screen', ['role' => 'asprak', 'page' => 'dashboard']) }}">Asprak →</a><a href="{{ route('lms.screen', ['role' => 'admin', 'page' => 'dashboard']) }}">Admin →</a></div></div>
                <p class="login-note">Akun Asprak dan Admin dikelola oleh Admin.</p>
            </div>
        </main>
    </div>
</body>
</html>
