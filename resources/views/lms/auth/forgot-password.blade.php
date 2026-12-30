@extends('lms.layouts.access', ['title' => 'Lupa kata sandi'])

{{-- [FITUR: RESET PASSWORD] Alamat email dikirim ke PasswordResetController::sendLink. --}}
@section('content')
<h2>Lupa kata sandi?</h2>
<p class="login-subtitle">Masukkan email akun untuk menerima tautan pengaturan kata sandi.</p><p class="login-subtitle">Tautan berlaku 60 menit.</p>
    @if (session('status'))<p class="login-subtitle" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<p class="login-error" role="alert">{{ $errors->first() }}</p>@endif
    <form class="login-form" method="POST" action="{{ route('password.email') }}">@csrf
        <label class="login-label" for="recovery-email">Email akun</label><input class="login-input" id="recovery-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
        <button class="login-submit" type="submit">Kirim tautan reset</button>
    </form><div class="login-footer"><a class="login-link" href="{{ route('login') }}">Kembali ke login</a><a class="login-link" href="{{ route('help.create') }}">Butuh bantuan?</a></div>
@endsection
