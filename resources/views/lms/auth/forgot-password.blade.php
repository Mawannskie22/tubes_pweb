<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Lupa kata sandi · LMS Labor</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="login-body"><main class="login-shell"><section class="login-intro"><a class="login-brand" href="{{ route('login') }}">LMS Labor</a><p class="login-pill">AKUN KAMPUS</p><h1 class="login-title">Pulihkan akses akunmu.</h1><p class="login-lead">Masukkan email akun untuk menerima tautan pengaturan kata sandi.</p></section>
<section class="login-main"><div class="login-card"><p class="login-eyebrow">PEMULIHAN AKUN</p><h2>Lupa kata sandi?</h2><p class="login-subtitle">Tautan berlaku 60 menit.</p>
    @if (session('status'))<p class="login-subtitle" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<p class="login-error" role="alert">{{ $errors->first() }}</p>@endif
    <form class="login-form" method="POST" action="{{ route('password.email') }}">@csrf
        <label class="login-label" for="recovery-email">Email akun</label><input class="login-input" id="recovery-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
        <button class="login-submit" type="submit">Kirim tautan reset</button>
    </form><div class="login-footer"><a class="login-link" href="{{ route('login') }}">Kembali ke login</a><a class="login-link" href="{{ route('help.create') }}">Butuh bantuan?</a></div>
</div></section></main></body></html>
