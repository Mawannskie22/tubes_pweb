<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Atur kata sandi · LMS Labor</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="login-body"><main class="login-shell"><section class="login-intro"><a class="login-brand" href="{{ route('login') }}">LMS Labor</a><p class="login-pill">AKUN KAMPUS</p><h1 class="login-title">Atur kata sandi baru.</h1><p class="login-lead">Gunakan sekurangnya 10 karakter dengan huruf dan angka.</p></section>
<section class="login-main"><div class="login-card"><p class="login-eyebrow">PEMULIHAN AKUN</p><h2>Kata sandi baru</h2>
    @if ($errors->any())<p class="login-error" role="alert">{{ $errors->first() }}</p>@endif
    <form class="login-form" method="POST" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}">
        <label class="login-label" for="reset-email">Email akun</label><input class="login-input" id="reset-email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
        <label class="login-label" for="reset-password">Kata sandi baru</label><input class="login-input" id="reset-password" type="password" name="password" autocomplete="new-password" minlength="10" required>
        <label class="login-label" for="reset-confirmation">Konfirmasi kata sandi</label><input class="login-input" id="reset-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="10" required>
        <button class="login-submit" type="submit">Simpan kata sandi</button>
    </form><div class="login-footer"><a class="login-link" href="{{ route('login') }}">Kembali ke login</a></div>
</div></section></main></body></html>
